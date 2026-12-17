"""Measure equivalent-size JPEG/WebP encodings of four known gallery images."""
import base64
import hashlib
import io
import json
import math
import os
import re
import urllib.request
from PIL import Image, ImageChops, ImageOps

class RejectRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        raise RuntimeError("Unexpected image redirect")

origin="https://pagespeed.schallenkammer.de"
token=base64.b64encode((os.environ.pop("U")+":"+os.environ.pop("P")).encode()).decode()
client=urllib.request.build_opener(RejectRedirect)
targets=json.load(open("gallery-images.json",encoding="utf-8"))
pattern=r"/media/catalog/product/cache/[a-f0-9]{32}/[a-z]/[a-z]/[a-zA-Z0-9_\-.]+\.jpg"
for route,path in targets.items():
    if not re.fullmatch(pattern,path):
        raise RuntimeError("Unexpected image path")
    request=urllib.request.Request(origin+path,headers={"Authorization":"Basic "+token})
    with client.open(request,timeout=20) as response:
        if response.headers.get_content_type()!="image/jpeg":
            raise RuntimeError("Unexpected image content type")
        original=response.read(500001)
    if len(original)>500000:
        raise RuntimeError("Unexpected image length")
    with Image.open(io.BytesIO(original)) as jpeg:
        jpeg.load()
        source=ImageOps.exif_transpose(jpeg).convert("RGB")
        profile=jpeg.info.get("icc_profile")
    if min(source.size)<250 or max(source.size)>1600:
        raise RuntimeError("Unexpected image dimensions")
    results=[]
    for quality in (None,95,92,90,88):
        output=io.BytesIO()
        metadata={"icc_profile":profile} if profile else {}
        source.save(output,format="WEBP",lossless=quality is None,quality=quality or 100,method=6,**metadata)
        with Image.open(io.BytesIO(output.getvalue())) as encoded:
            diff=ImageChops.difference(source,encoded.convert("RGB")).histogram()
        pixels=source.width*source.height*3
        error=sum((i%256)**2*n for i,n in enumerate(diff))/pixels
        psnr=round(10*math.log10(255**2/error),2) if error else None
        high=round(sum(n for i,n in enumerate(diff) if i%256>16)*100/pixels,3)
        results.append([quality or "lossless",output.tell(),psnr,high])
    print("::notice::Gallery format "+json.dumps([route,path,source.size,len(original),
        hashlib.sha256(original).hexdigest(),results],separators=(",",":")))
