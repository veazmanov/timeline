#!/usr/bin/env python3
"""
Cut a world shaded-relief image (equirectangular, e.g. Natural Earth SR_HR.tif) into
Web Mercator map tiles for Leaflet: public/tiles/relief/{z}/{x}/{y}.webp

Each tile is transparent where the land is flat (and on the sea), dark where the relief is in
shadow and light where it catches the light, so it can lie over the vector land without hiding it.

    python3 bin/relief_tiles.py SR_HR.tif public/tiles/relief

Whole world at zooms 0-5; Europe and the Mediterranean (EUROPE below) also at zooms 6-7.
Needs Pillow and numpy.
"""
import math
import shutil
import sys
from pathlib import Path

import numpy as np
from PIL import Image

Image.MAX_IMAGE_PIXELS = None  # the 1:10m image is 21600 x 10800

WORLD_ZOOMS = range(0, 6)
DETAIL_ZOOMS = range(6, 8)
EUROPE = (-25.0, 27.0, 50.0, 72.0)  # west, south, east, north (degrees)
TILE = 256
GAIN = 2.4          # alpha per grey level away from "flat"
MAX_SHADOW = 150    # most opaque a shadow gets (0-255)
MAX_LIGHT = 90      # most opaque a highlight gets


def tile_range(z, bounds=None):
    n = 2 ** z
    if bounds is None:
        return range(n), range(n)
    w, s, e, nth = bounds
    x0, x1 = lon_to_x(w, z), lon_to_x(e, z)
    y0, y1 = lat_to_y(nth, z), lat_to_y(s, z)
    return range(max(0, x0), min(n - 1, x1) + 1), range(max(0, y0), min(n - 1, y1) + 1)


def lon_to_x(lon, z):
    return int((lon + 180) / 360 * 2 ** z)


def lat_to_y(lat, z):
    r = math.radians(lat)
    return int((1 - math.log(math.tan(r) + 1 / math.cos(r)) / math.pi) / 2 * 2 ** z)


def source_for_zoom(img, z):
    """The source scaled down to about twice the tiles' resolution, so low zooms average instead of alias."""
    want = TILE * 2 ** z * 2
    if img.width <= want:
        return np.asarray(img)  # stays 8-bit: the full image as float would need about 1 GB
    return np.asarray(img.resize((want, want // 2), Image.BOX))


def render(src, z, x, y, flat):
    h, w = src.shape
    n = TILE * 2 ** z
    g = np.arange(TILE, dtype=np.float64) + 0.5
    lon = (x * TILE + g) / n * 360 - 180                                   # per column
    lat = np.degrees(np.arctan(np.sinh(np.pi * (1 - 2 * (y * TILE + g) / n))))  # per row
    col = (lon + 180) / 360 * w - 0.5
    row = (90 - lat) / 180 * h - 0.5
    cc, rr = np.meshgrid(col, row)
    c0 = np.clip(np.floor(cc).astype(int), 0, w - 1); c1 = np.clip(c0 + 1, 0, w - 1)
    r0 = np.clip(np.floor(rr).astype(int), 0, h - 1); r1 = np.clip(r0 + 1, 0, h - 1)
    fc = np.clip(cc - np.floor(cc), 0, 1); fr = np.clip(rr - np.floor(rr), 0, 1)
    f32 = lambda a: a.astype(np.float32)
    v = (f32(src[r0, c0]) * (1 - fc) * (1 - fr) + f32(src[r0, c1]) * fc * (1 - fr)
         + f32(src[r1, c0]) * (1 - fc) * fr + f32(src[r1, c1]) * fc * fr)
    d = v - flat
    rgba = np.zeros((TILE, TILE, 4), dtype=np.uint8)
    light = d > 0
    rgba[..., :3][light] = 255
    rgba[..., 3] = np.where(light, np.clip(d * GAIN, 0, MAX_LIGHT), np.clip(-d * GAIN, 0, MAX_SHADOW)).astype(np.uint8)
    return rgba


def main(src_path, out_dir):
    out = Path(out_dir)
    if out.exists():
        shutil.rmtree(out)
    img = Image.open(src_path).convert('L')
    small = np.asarray(img.resize((2048, 1024), Image.BOX))
    flat = float(np.bincount(small.ravel(), minlength=256).argmax())  # the commonest grey: sea and plains
    print(f'{img.width} x {img.height}, flat grey = {flat:.0f}')
    # Sea and flat land give empty tiles: write one ready-made blank file for those instead of encoding each.
    buf = __import__('io').BytesIO()
    Image.new('RGBA', (TILE, TILE), (0, 0, 0, 0)).save(buf, 'WEBP', lossless=True)
    blank = buf.getvalue()
    total = empty = 0
    for zooms, bounds in ((WORLD_ZOOMS, None), (DETAIL_ZOOMS, EUROPE)):
        for z in zooms:
            src = source_for_zoom(img, z)
            xs, ys = tile_range(z, bounds)
            for x in xs:
                (out / str(z) / str(x)).mkdir(parents=True, exist_ok=True)
                for y in ys:
                    rgba = render(src, z, x, y, flat)
                    path = out / str(z) / str(x) / f'{y}.webp'
                    if not rgba[..., 3].any():
                        path.write_bytes(blank)
                        empty += 1
                    else:
                        Image.fromarray(rgba, 'RGBA').save(path, 'WEBP', quality=70, method=3)
                    total += 1
            print(f'zoom {z}: {len(xs) * len(ys)} tiles')
    size = sum(f.stat().st_size for f in out.rglob('*.webp'))
    print(f'{total} tiles ({empty} empty), {size / 1e6:.1f} MB in {out}')


if __name__ == '__main__':
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    main(sys.argv[1], sys.argv[2])
