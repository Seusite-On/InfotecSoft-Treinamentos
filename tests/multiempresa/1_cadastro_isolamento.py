import requests,re,json
B='http://127.0.0.1:8101'
def signup(s,empresa,slug,user,cnpj):
    r=s.get(B+'/cadastro'); tok=re.search(r'CSRF=("[^"]+")',r.text).group(1); tok=json.loads(tok)
    return s.post(B+'/cadastro/api',json=dict(csrf=tok,empresa=empresa,slug=slug,cnpj=cnpj,nome='Maria Souza',fone='64999998888',email=f'{slug}@x.com',user=user,pw='Senha12345'))
s=requests.Session()
print('root', s.get(B+'/',allow_redirects=False).status_code)
r=signup(s,'Acme Sistemas','acme','maria','11222333000181'); print('acme',r.status_code,r.text[:120])
r=signup(s,'Beta Ltda','beta','joao','11444777000161'); print('beta',r.status_code,r.text[:120])
r=signup(s,'Dup','acme','x','11222333000181'); print('dup',r.status_code,r.text[:140])
r=signup(s,'Bad','infotecsoft','x','11222333000181'); print('reserved',r.status_code,r.text[:140])
# login acme
a=requests.Session(); st=a.get(B+'/acme/api/state').json(); print('acme state systems',len(st.get('systems',[])),'csrf' in st)
lg=a.post(B+'/acme/api/login',json={'username':'maria','password':'Senha12345'},headers={'X-CSRF-TOKEN':st['csrf']}); print('acme login',lg.status_code,lg.text[:100])
st=a.get(B+'/acme/api/state').json(); print('me',st.get('me',{}).get('nome') if st.get('me') else None, 'lessons',len(st.get('lessons',[])))
# cross: acme session cookie on beta
print('beta state with acme cookies me=', a.get(B+'/beta/api/state').json().get('me'))
# beta login with acme creds fails
b=requests.Session(); st=b.get(B+'/beta/api/state').json(); lg=b.post(B+'/beta/api/login',json={'username':'maria','password':'Senha12345'},headers={'X-CSRF-TOKEN':st['csrf']}); print('beta login acme creds',lg.status_code)
# html portal
h=a.get(B+'/acme/').text; print('brand in html', 'Acme Sistemas' in h, 'InfotecSoft' in h, 'ZBASE' in h)
print('notfound', requests.get(B+'/naoexiste/').status_code)
print('slash redirect', requests.get(B+'/acme',allow_redirects=False).headers.get('Location'))
