"""Original CAB-IT explanatory diagrams. No third-party photos or product screenshots.
GIFs play once (4 seconds), then retain the complete readable diagram.
Requires Pillow. Static WebP covers remain the canonical sharing images.
"""
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont
import json, math

ROOT=Path(__file__).resolve().parents[1]
W,H=1200,675
FONT=Path('C:/Windows/Fonts')
def font(size,bold=False): return ImageFont.truetype(str(FONT/('segoeuib.ttf' if bold else 'segoeui.ttf')),size)
def wrap(draw,text,ft,width):
    lines=[];line=''
    for word in text.split():
        candidate=(line+' '+word).strip()
        if draw.textlength(candidate,font=ft)>width and line:lines.append(line);line=word
        else:line=candidate
    if line:lines.append(line)
    return lines
def icon(draw,x,y,n,color):
    # Distinct process glyphs: input, selection, confirmation and result.
    if n==0:
        draw.rounded_rectangle((x,y,x+36,y+30),7,outline=color,width=3)
        draw.line((x+8,y+10,x+27,y+10),fill=color,width=3);draw.line((x+8,y+20,x+21,y+20),fill=color,width=3)
    elif n==1:
        for i in range(3):
            yy=y+5+i*11;draw.line((x,yy,x+36,yy),fill=color,width=3);xx=x+8+i*9;draw.ellipse((xx-4,yy-4,xx+4,yy+4),fill=color)
    elif n==2:
        draw.ellipse((x,y-2,x+35,y+33),outline=color,width=3);draw.line((x+9,y+15,x+16,y+22,x+27,y+9),fill=color,width=3)
    else:
        for i in range(3):draw.rounded_rectangle((x+i*13,y+23-i*9,x+8+i*13,y+34),3,fill=color)

def render(item,n,kind,active=None):
    palettes=[((0,132,119),(231,247,243)),((30,96,193),(234,242,255)),((110,72,168),(244,238,251)),((150,104,30),(253,246,230))]
    accent,tint=palettes[n%4];img=Image.new('RGB',(W,H),(249,251,253));d=ImageDraw.Draw(img)
    # Soft radial colour stays inside the illustration, not behind page text.
    bg=Image.new('RGB',(300,169));px=bg.load()
    for y in range(169):
        for x in range(300):
            v=max(0,1-math.hypot((x-265)/210,(y-25)/200))*.8
            px[x,y]=tuple(round(249*(1-v)+tint[0]*v) if j==0 else round((251 if j==1 else 253)*(1-v)+tint[j]*v) for j in range(3))
    img=bg.resize((W,H),Image.Resampling.BICUBIC);d=ImageDraw.Draw(img)
    logo=Image.open(ROOT/'assets/img/brand/favicon-192.png').convert('RGBA').resize((58,58),Image.Resampling.LANCZOS)
    img.paste(logo,(49,38),logo)
    d.text((120,41),'CAB-IT Expert',font=font(25,True),fill=(20,48,66))
    d.text((120,73),'Idei clare. Pași aplicabili.',font=font(17),fill=(89,112,129))
    badge='GHID DE SĂRBĂTORI' if kind=='articles' else 'TEHNOLOGIE · ANALIZA CAB-IT'
    bw=d.textlength(badge,font=font(15,True))+36
    d.rounded_rectangle((W-50-bw,47,W-50,86),19,fill='white',outline=(220,230,236))
    d.text((W-32-bw,57),badge,font=font(15,True),fill=accent)
    d.line((52,119,1148,119),fill=(219,231,236),width=1)
    # Left editorial headline, right four-step explanatory flow.
    lines=wrap(d,item['visual'],font(47,True),490)
    if len(lines)>4:lines=wrap(d,item['visual'],font(40,True),490);size=40
    else:size=47
    for i,line in enumerate(lines):d.text((55,173+i*(size+9)),line,font=font(size,True),fill=(15,43,64))
    by=185+len(lines)*(size+9)+18
    sub='Pregătește decembrie.\nConstruiește un început de an mai clar.' if kind=='articles' else 'Ce se schimbă și cum evaluezi\nutilitatea pentru afacerea ta.'
    for i,line in enumerate(sub.split('\n')):d.text((58,by+i*30),line,font=font(21),fill=(88,108,124))
    d.rounded_rectangle((58,548,448,593),22,fill=accent)
    d.text((80,558),'EXPLICAȚII · EXEMPLE · DECIZII',font=font(16,True),fill='white')
    # All labels visible in every frame; animation is purely supplemental.
    coords=[(602,166),(888,166),(602,367),(888,367)]
    for j,(x,y) in enumerate(coords):
        selected=active is None or j==active
        d.rounded_rectangle((x+2,y+7,x+258,y+176),23,fill=(229,236,241))
        d.rounded_rectangle((x,y,x+256,y+169),23,fill='white',outline=accent if selected else (221,230,236),width=2 if selected else 1)
        d.rounded_rectangle((x+19,y+18,x+77,y+76),17,fill=tint)
        icon(d,x+30,y+30,j,accent)
        d.text((x+210,y+25),str(j+1).zfill(2),font=font(18,True),fill=(145,162,175))
        labels=wrap(d,item['steps'][j],font(23,True),218)
        for k,line in enumerate(labels):d.text((x+19,y+97+k*28),line,font=font(23,True),fill=(20,48,66))
    for x,y in [(872,248),(872,450)]:
        d.line((x-7,y,x+5,y),fill=accent,width=2);d.line((x,y-5,x+5,y,x,y+5),fill=accent,width=2)
    d.text((603,565),'01 → 02 → 03 → 04',font=font(21,True),fill=accent)
    d.text((55,634),'cab-it.ro',font=font(16,True),fill=(61,87,104))
    d.text((755,634),'Ilustrație editorială originală CAB-IT',font=font(15),fill=(102,124,138))
    return img

def main():
    manifest=[]
    for kind,report,folder in [('news','news-batch-2026-12-10-report.json','news/decembrie-2026-lot3'),('articles','holiday-articles-2026-report.json','articles/sarbatori-2026')]:
        items=json.loads((ROOT/'cabit-cms/data'/report).read_text(encoding='utf-8'));out=ROOT/'uploads'/folder;out.mkdir(parents=True,exist_ok=True)
        for n,item in enumerate(items):
            cover=render(item,n,kind);dest=out/(item['key']+'.webp');cover.save(dest,quality=88,method=6)
            manifest.append(dict(path=dest.relative_to(ROOT).as_posix(),bytes=dest.stat().st_size))
            if item['animated']:
                frames=[render(item,n,kind,k) for k in range(4)]+[cover]
                # Omit the loop extension: play once, 4s in total, then stop.
                gif=out/(item['key']+'.gif');frames[0].save(gif,save_all=True,append_images=frames[1:],duration=[650,650,650,650,1400],optimize=True,disposal=1)
                manifest.append(dict(path=gif.relative_to(ROOT).as_posix(),bytes=gif.stat().st_size))
    (ROOT/'cabit-cms/data/editorial-media-december-2026.json').write_text(json.dumps(manifest,indent=2)+'\n',encoding='utf-8')
    print(json.dumps({'files':len(manifest),'bytes':sum(x['bytes'] for x in manifest)}))
if __name__=='__main__':main()
