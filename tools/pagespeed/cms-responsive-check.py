import hashlib
import json
import math
from pathlib import Path
import sys
from PIL import Image, ImageChops, ImageStat

for source in map(Path, sys.argv[1:]):
    original=Image.open(source)
    if original.format!='WEBP' or original.width!=1200 or original.mode!='RGB' or getattr(original,'n_frames',1)!=1:
        raise ValueError('Unexpected source dimensions or format')
    profile=original.info.get('icc_profile')
    size=(720,round(original.height*720/original.width))
    resized=original.resize(size,Image.Resampling.LANCZOS)
    target=source.with_name(source.stem+'-720.webp')
    resized.save(target,'WEBP',quality=90,method=6,**({'icc_profile':profile} if profile else {}))
    with Image.open(target) as converted:
        if converted.size!=size or converted.info.get('icc_profile')!=profile:
            raise ValueError('Image geometry or colour profile changed')
        limits=[]
        for width in (342,599,684):
            box=(width,round(original.height*width/original.width))
            ref=original.resize(box,Image.Resampling.LANCZOS)
            estimate=converted.resize(box,Image.Resampling.LANCZOS)
            rms=ImageStat.Stat(ImageChops.difference(ref,estimate)).rms
            noise=math.sqrt(sum(channel**2 for channel in rms)/3)
            limits.append(round(20*math.log10(255/noise),2) if noise else 100)
    sizes=[source.stat().st_size,target.stat().st_size]
    print('::notice::PageSpeed CMS responsive image '+json.dumps({
        'file':source.name,'before':sizes[0],'after':sizes[1],'width':size[0],
        'psnr':limits,'candidatePassed':min(limits)>=36 and sizes[1]<=sizes[0]*.85,
        'sourceSha':hashlib.sha256(source.read_bytes()).hexdigest(),
        'candidateSha':hashlib.sha256(target.read_bytes()).hexdigest(),
    }))
