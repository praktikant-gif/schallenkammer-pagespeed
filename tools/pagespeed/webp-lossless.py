from pathlib import Path
import sys
from PIL import Image

source, target = map(Path, sys.argv[1:])
with Image.open(source) as image:
    if image.format != 'PNG' or getattr(image, 'n_frames', 1) != 1:
        raise ValueError('Expected a single PNG')
    if image.width > 1000 or image.height > 1000:
        raise ValueError('Unexpected catalogue image size')
    pixels = image.convert('RGBA')
    profile = image.info.get('icc_profile')
    options = {'icc_profile': profile} if profile else {}
    pixels.save(target, format='WEBP', lossless=True, exact=True, method=6, **options)
with Image.open(target) as converted:
    if converted.size != pixels.size or converted.convert('RGBA').tobytes() != pixels.tobytes():
        raise ValueError('Decoded pixel data differ')
    if converted.info.get('icc_profile') != profile:
        raise ValueError('ICC profile differs')
    if source.stat().st_size <= target.stat().st_size:
        raise ValueError('Candidate representation did not shrink')
    print(converted.width, converted.height, source.stat().st_size, target.stat().st_size)
