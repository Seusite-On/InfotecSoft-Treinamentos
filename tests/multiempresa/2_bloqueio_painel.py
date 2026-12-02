import requests,re,json,subprocess
B='http://127.0.0.1:8101'
M=['mysql','-uroot','-S','/run/mysqld/mysqld.sock','treinamentos_t2','-N','-e']
def sql(q): return subprocess.run(M+[q],capture_output=True,text=True).stdout.strip()
def login(slug,u):
    s=requests.Session(); st=s.get(f'{B}/{slug}/api/state').json(); s.h={'X-CSRF-TOKEN':st['csrf']}
    r=s.post(f'{B}/{slug}/api/login',json={'username':u,'password':'Senha12345'},headers=s.h); st=s.get(f'{B}/{slug}/api/state').json(); s.h={'X-CSRF-TOKEN':st['csrf']}; return s
a=login('acme','maria')
r=a.post(B+'/acme/api/systems',json={'name':'ERP Acme','desc':'Sistema da Acme','icon':'box','color':'#1E6FE0'},headers=a.h); print('create system',r.status_code,r.text[:100])
st=a.get(B+'/acme/api/state').json(); print('acme systems',[x['name'] for x in st['systems']])
b=login('beta','joao'); stb=b.get(B+'/beta/api/state').json(); print('beta systems',[x['name'] for x in stb['systems']])
print('db t1_systems',sql('select name from t1_systems'),'| t2_systems',sql('select count(*) from t2_systems'),'| infotec systems',sql('select count(*) from systems'))
# session tamper: put acme session id into beta cookie name
ck={c.name:c.value for c in a.cookies}; acme_sid=[v for k,v in ck.items() if k.endswith('_1')][0]
t=requests.Session(); t.cookies.set('treinamentos_sid_2',acme_sid); print('tamper me',t.get(B+'/beta/api/state').json().get('me'))
# blocked
sql("update zenim_tenants set trial_ends_at=NOW()-INTERVAL 1 DAY where slug='beta'")
r=requests.get(B+'/beta/'); print('blocked html',r.status_code,'Teste grátis encerrado' in r.text)
r=requests.get(B+'/beta/api/state'); print('blocked api',r.status_code,r.text[:80])
# owner panel
o=requests.Session(); r=o.get(B+'/painel'); tok=re.search(r'name="csrf" value="([^"]+)"',r.text).group(1)
r=o.post(B+'/painel/criar',data={'csrf':tok,'codigo':'errado','senha':'SenhaForte123','senha2':'SenhaForte123'}); print('wrong code','incorreto' in r.text)
r=o.post(B+'/painel/criar',data={'csrf':tok,'codigo':'codigo-teste-123','senha':'SenhaForte123','senha2':'SenhaForte123'}); print('setup ok','Empresas no Zenim' in r.text)
tid=sql("select tenant_id from zenim_tenants where slug='beta'")
r=o.post(B+'/painel/acao',data={'csrf':tok,'id':tid,'acao':'mes'}); print('liberar','Liberado por 1 mês' in r.text, sql("select status,plan,paid_until from zenim_tenants where slug='beta'"))
print('beta after pay',requests.get(B+'/beta/api/state').status_code)
o2=requests.Session(); print('panel no login','Senha' in o2.get(B+'/painel').text and 'Empresas no Zenim' not in o2.get(B+'/painel').text)
print('owner file perms', subprocess.run(['stat','-c','%a','/tmp/msite/storage/zenim_owner.json'],capture_output=True,text=True).stdout.strip())
print('tenant marker', subprocess.run(['ls','/tmp/msite/storage/tenants/1/security'],capture_output=True,text=True).stdout.split())
