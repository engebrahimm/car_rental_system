from pathlib import Path
from PIL import Image

root = Path(__file__).resolve().parents[1]
sources = [root / "public/assets/images/logo.png"]
sources.extend(sorted((root / "public/assets/images/cars").glob("*.png")))

for source in sources:
    image = Image.open(source).convert("RGBA")
    background = Image.new("RGB", image.size, "white")
    background.paste(image, mask=image.getchannel("A"))
    if source.name == "logo.png":
        target = root / "public/assets/images/pdf/logo.jpg"
    else:
        target = root / "public/assets/images/cars/pdf" / f"{source.stem}.jpg"
    target.parent.mkdir(parents=True, exist_ok=True)
    background.save(target, "JPEG", quality=92, optimize=True)
