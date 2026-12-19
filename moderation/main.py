"""Private, CPU-only moderation; never authorizes publication."""
import os, secrets, io
from contextlib import asynccontextmanager
from fastapi import FastAPI, File, UploadFile, Header, HTTPException
from PIL import Image
import torch
import timm
from timm.data import resolve_model_data_config, create_transform
from huggingface_hub import hf_hub_download
import json

MODEL = "OwenElliott/image-safety-classifier-s"
SECRET = os.environ.get("MODERATION_SECRET", "")
THRESHOLD = float(os.environ.get("FLAG_THRESHOLD", "0.35"))
Image.MAX_IMAGE_PIXELS = 24_000_000
model = transform = labels = None

@asynccontextmanager
async def lifespan(app):
    global model, transform, labels
    if len(SECRET) < 32:
        raise RuntimeError("Set MODERATION_SECRET to at least 32 characters")
    torch.set_num_threads(int(os.getenv("TORCH_THREADS", "2")))
    model = timm.create_model("hf-hub:" + MODEL, pretrained=True).eval().cpu()
    transform = create_transform(**resolve_model_data_config(model), is_training=False)
    with open(hf_hub_download(MODEL, "config.json"), encoding="utf-8") as f:
        cfg = json.load(f)
    labels = cfg.get("label_names") or cfg.get("pretrained_cfg", {}).get("label_names")
    if not labels and cfg.get("id2label"):
        labels = [cfg["id2label"][str(i)] for i in range(len(cfg["id2label"]))]
    if not labels:
        raise RuntimeError("Model class mapping not available; refuse to guess")
    labels = [str(x).upper() for x in labels]
    if set(labels) != {"SFW", "NSFW", "NSFL"}:
        raise RuntimeError("Unexpected model label mapping: " + str(labels))
    yield

app = FastAPI(lifespan=lifespan, docs_url=None, redoc_url=None, openapi_url=None)

def authorize(authorization):
    if not secrets.compare_digest(authorization or "", "Bearer " + SECRET):
        raise HTTPException(401, "Unauthorized")

@app.get("/health")
def health(authorization: str | None = Header(default=None)):
    authorize(authorization)
    return {"ready": model is not None}

@app.post("/classify")
def classify(file: UploadFile = File(...), authorization: str | None = Header(default=None)):
    authorize(authorization)
    raw = file.file.read(10 * 1024 * 1024 + 1)
    if len(raw) > 10 * 1024 * 1024:
        raise HTTPException(413, "File too large")
    try:
        with Image.open(io.BytesIO(raw)) as img:
            if img.width * img.height > 24_000_000:
                raise ValueError("Dimensions")
            x = transform(img.convert("RGB")).unsqueeze(0)
        with torch.inference_mode():
            probs = model(x).softmax(dim=1)[0].tolist()
        scores = dict(zip(labels, probs, strict=True))
    except Exception:
        raise HTTPException(422, "Image could not be classified")
    risk = scores["NSFW"] + scores["NSFL"]
    return {"status": "flagged" if risk >= THRESHOLD else "safe", "scores": scores, "model": MODEL, "threshold": THRESHOLD}
