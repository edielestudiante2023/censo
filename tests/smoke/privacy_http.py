# Run from repository root after php spark privacy:smoke prepare and starting its local router.
import re,html,urllib.request,urllib.parse,http.cookiejar
class Response:
 def __init__(self,r):self.content=r.read();self.text=self.content.decode('utf8',errors='replace')
 def raise_for_status(self):pass
class Session:
 def __init__(self):self.o=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
 def get(self,u):return Response(self.o.open(u,timeout=90))
 def post(self,u,data):return Response(self.o.open(u,urllib.parse.urlencode(data).encode(),timeout=90))
from pathlib import Path
s=Session(); base='http://127.0.0.1:8098/q/'
def hidden(t):
 return {html.unescape(k):html.unescape(v) for k,v in re.findall(r'<input[^>]*name="([^"]+)"[^>]*value="([^"]*)"',t) if k.startswith('csrf') or k in ('privacy_nonce','inmueble_id')}
def get(token):
 r=s.get(base+token);r.raise_for_status();return hidden(r.text)
def form(token,unit=1):
 d=get(token);d['inmueble_id']=unit;r=s.post(base+token+'/form',data=d);r.raise_for_status();return r
p='smoke-poblacional-1'
r=form(p,2);assert 'privacy_nonce' not in hidden(r.text)
d=get(p);d.update(inmueble_id=1,autorizacion_datos=1);r=s.post(base+p+'/submit',data=d);assert 'Revisa la informacion' in r.text
r=form(p);d=hidden(r.text);assert 'privacy_nonce' in d
r=s.post(base+p+'/submit',data=d);assert 'Revisa la informacion' in r.text
for token in (p,'smoke-mascotas-1'):
 d=hidden(form(token).text);d.update(firmante_nombre='Persona Ficticia',firmante_documento='1000000000',autorizacion_datos='1',num_adultos='1',num_menores='1',calidad_titular='propietario',discapacidad_descripcion='NO GUARDAR',observaciones='NO GUARDAR')
 d['menor_nombre[0]']='NO GUARDAR';d['adulto_nombre[0]']='NO GUARDAR'
 if 'mascotas' in token:d.update({'mascota_nombre[0]':'Ficticio','tipo_mascota_id[0]':'1'})
 r=s.post(base+token+'/submit',data=d);Path('build/smoke-response.html').write_text(r.text,encoding='utf8');r.raise_for_status()
 pdf=s.get(base+token+'/pdf');assert pdf.content.startswith(b'%PDF'),r.text[-1000:]
 Path('build/'+token+'.pdf').write_bytes(pdf.content)
 fresh=get(token);d.update({k:v for k,v in fresh.items() if k.startswith('csrf')});r=s.post(base+token+'/submit',data=d);assert 'Revisa la informacion' in r.text
 print('OK formulario, PDF y rechazo de repeticion:',token)
print('OK rechazo sin consentimiento, sin nonce y inmueble de otro cliente')
