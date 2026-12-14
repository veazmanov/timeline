"""From the repo root run python3 bin/fetch-glo90, then this with the
Pillow/numpy environment from bin/build-relief. Writes 1.75x XYZ tiles for
z6 x32..35, y20..23 and their descendants through z9 (~110 m/pixel).
"""
from pathlib import Path
import math
from io import BytesIO
import numpy as np
from PIL import Image

cache = Path('storage/app/glo90')
out = Path('public/tiles/glo90')
size = 512


def latitude(y):
    return np.degrees(np.arctan(np.sinh(np.pi * (1 - 2*y/64))))


def mosaic(x, y):
    # Work one z6 tile at a time. GLO-90 posts are grid points, and
    # east-west spacing increases at 50 degrees north.
    west = (x-32)*360/64
    east = west + 360/64
    left = max(0, math.floor(west-.04))
    right = math.ceil(east+.04)
    north = math.ceil(latitude(y)+.04)
    south = math.floor(latitude(y+1)-.04)
    dem = np.zeros(((north-south)*1200, (right-left)*1200), np.float32)
    for lat in range(south,north):
        for lon in range(left,right):
            path = cache / f'{lat}-{lon}.tif'
            if not path.exists() and path.with_suffix('.sea').exists():
                continue
            with Image.open(path) as src:
                j, i = (north-lat-1)*1200, (lon-left)*1200
                dem[j:j+1200,i:i+1200] = src.resize((1200,1200), Image.Resampling.BILINEAR)
    # Eight extra samples on each side for seamless gradients at all scales.
    g = (np.arange(-8,4104)+.5)/4096
    cols = ((west-left + g*360/64)*1200).clip(0,dem.shape[1]-2)
    rows = (north-latitude(y+g))*1200
    c = cols.astype(int)
    f = (cols-c).astype(np.float32)
    result = np.empty((len(g),len(g)), np.float32)
    for k,r in enumerate(rows):
        i = int(r)
        line = dem[i]*(1-(r-i)) + dem[i+1]*(r-i)
        result[k] = line[c]*(1-f)+line[c+1]*f
    return Image.fromarray(result)


def shade(height, y, z):
    # Blend NW, west and north lighting, compress steep slopes to keep
    # the alpine shadows light enough for overlaid type.
    h = np.asarray(height)
    lat = latitude(y+(np.arange(h.shape[0])+.5-h.shape[0]/514)/(512*2**(z-6)))
    meters = (40075017/(size*2**z)*np.cos(np.radians(lat))).astype('f')[:,None]
    sy,sx = np.gradient(h)
    sx /= meters
    sy /= meters
    gain = 5 * 1.24**(9-z)
    norm = np.sqrt(1+gain**2*(sx*sx+sy*sy))
    light = (.48 + gain*(.5*(sx+sy)+.25*sx+.15*sy))/norm - .48
    return Image.fromarray(light)


def encode(light):
    # Resample signed shading before splitting highlights and shadows.
    # A small alpha palette keeps the WebP lossless encoder efficient.
    n = 448
    d = np.asarray(Image.fromarray(light).resize((n, n), Image.Resampling.LANCZOS))
    rgba = np.empty((n, n, 4), np.uint8)
    rgba[:, :, :3] = np.where(d > 0, 255, 0)[:, :, None]
    alpha = np.where(d > 0, d * 150, -d * 74).clip(0, 105)
    for step in (6, 8, 10, 12, 16):
        rgba[:, :, 3] = np.rint(alpha / step) * step
        buf = BytesIO()
        Image.fromarray(rgba).save(buf, 'WEBP', lossless=True, method=3)
        if buf.tell() < 100_000:
            break
    return buf.getvalue()


def build(x,y):
    height = mosaic(x,y)
    for z in range(6,10):
        n = 2**(z-6)
        small = height.resize((514*n,514*n),Image.Resampling.BOX)
        relief = shade(small,y,z)
        for i in range(n):
            folder = out/str(z)/str(x*n+i)
            folder.mkdir(parents=True,exist_ok=True)
            for j in range(n):
                a,b = n+i*size,n+j*size
                d = np.asarray(relief.crop((a,b,a+size,b+size)))
                (folder/f'{y*n+j}.webp').write_bytes(encode(d))
    print(x,y,flush=True)


if __name__ == '__main__':
    for y in range(23,19,-1):
        for x in range(32,36):
            build(x,y)
    (out/'ready').touch()
