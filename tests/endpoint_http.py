"""Call actual public endpoints and admin feedback page with mock only."""
import http.client,json,os,pathlib,shlex,shutil,socket,subprocess,tempfile,time,urllib.parse
pkg=pathlib.Path(__file__).resolve().parent.parent
php=os.environ.get('SM_PHP','php')
php_args=shlex.split(os.environ.get('SM_PHP_ARGS',''))
base23=pkg/'site'
# For standalone testing pass unpacked v2.3 package's site directory.
if len(__import__('sys').argv)>1:base23=pathlib.Path(__import__('sys').argv[1])
with tempfile.TemporaryDirectory(prefix='sm24-http-') as tmp:
    root=pathlib.Path(tmp)
    shutil.copytree(base23,root,dirs_exist_ok=True);shutil.copytree(pkg/'site',root,dirs_exist_ok=True)
    (root/'fixtures').mkdir();shutil.copy(pkg/'tests/service-stubs.php',root/'fixtures')
    p=root/'bitrix/modules/main/include/prolog_before.php';p.parent.mkdir(parents=True)
    shutil.copy(pkg/'tests/http-prolog.php',p)
    (root/'bitrix/header.php').write_text("<?php require __DIR__.'/modules/main/include/prolog_before.php'; ?>")
    (root/'bitrix/footer.php').write_text('')
    with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
    server=subprocess.Popen([php,*php_args,'-S',f'127.0.0.1:{port}','-t',str(root)],stdout=subprocess.PIPE,stderr=subprocess.PIPE)
    try:
        for i in range(50):
            try:
                with socket.create_connection(('127.0.0.1',port),timeout=.1):break
            except OSError:time.sleep(.1)
        else:raise RuntimeError('PHP server failed')
        def request(path,method,data,expect,user=0,redirect=None):
            marker=root/'.result.json'
            if marker.exists():marker.unlink()
            c=http.client.HTTPConnection('127.0.0.1',port,timeout=5)
            body=urllib.parse.urlencode(data)
            c.request(method,path,body=body if method=='POST' else None,headers={'Content-Type':'application/x-www-form-urlencoded','X-Test-User':str(user)})
            res=c.getresponse();body=res.read().decode()
            assert res.status==expect,(res.status,body)
            if redirect:assert res.getheader('Location')==redirect
            c.close()
            for i in range(50):
                if marker.exists():
                    try:return json.loads(marker.read_text()),body
                    except json.JSONDecodeError:pass
                time.sleep(.02)
            raise RuntimeError('No result')
        f='/personal/favorites/action/';fd='/personal/favorites/'
        data={'sessid':'test-token','operation':'add','product_id':'21'}
        s,_=request(f,'GET',{},405);assert not s['favorites'] and not s['session']
        s,_=request(f,'POST',{**data,'sessid':'bad'},403);assert not s['favorites']
        s,_=request(f,'POST',data,303,redirect=fd);assert s['session']['SM24_FAVORITES_GUEST']==[21] and not s['favorites']
        s,_=request(f,'POST',{**data,'user_id':'999'},303,user=5,redirect=fd)
        assert s['favorites']=={'5:21':{'USER_ID':5,'PRODUCT_ID':21}}
        s,_=request(f,'POST',{**data,'product_id':'900'},303,redirect=fd);assert not s['favorites'] and s['session']['SM24_FAVORITE_MESSAGE']['type']=='error'
        s,_=request(f,'POST',{**data,'operation':'merge'},303,redirect=fd);assert not s['favorites'] and s['session']['SM24_FAVORITE_MESSAGE']['type']=='error'
        contact='/contacts/send/'
        valid={'sessid':'test-token','name':'Тест','email':'student@example.test','message':'Учебное сообщение','consent':'Y','website':''}
        s,_=request(contact,'GET',{},405);assert not s['feedback']
        s,_=request(contact,'POST',{**valid,'sessid':'bad'},403);assert not s['feedback']
        s,_=request(contact,'POST',{**valid,'email':'bad'},303,redirect='/contacts/');assert not s['feedback'] and s['session']['SM24_FEEDBACK_MESSAGE']['type']=='error'
        s,_=request(contact,'POST',{**valid,'user_id':77},303,user=5,redirect='/contacts/')
        assert len(s['feedback'])==1 and s['feedback'][0]['USER_ID']==5
        assert s['session']['SM24_FEEDBACK_MESSAGE']['type']=='success'
        _,html=request('/contacts/','GET',{},200);assert 'action="/contacts/send/"' in html and 'name="sessid"' in html
        _,html=request(fd,'GET',{},200);assert 'Список пока пуст' in html
        for path in ['/delivery/','/about/','/articles/','/promotions/','/privacy/']:
            _,html=request(path,'GET',{},200);assert '<h1>' in html
        admin='/sportmatrix-admin/feedback/'
        s,html=request(admin,'GET',{},403);assert s['reads']==0 and 'student@example.test' not in html
        s,html=request(admin,'GET',{},403,user=5);assert s['reads']==0 and 'student@example.test' not in html
        s,html=request(admin,'GET',{},200,user=1);assert s['reads']==1 and '&lt;script&gt;bad&lt;/script&gt;' in html and '<script>bad</script>' not in html
        print('HTTP TESTS OK: GET and CSRF blocked, guest/account isolation and tampered identity, invalid forms rejected, feedback persisted by mock, public routes available, admin access and XSS escaping.')
    finally:
        server.terminate()
        try:server.wait(5)
        except subprocess.TimeoutExpired:server.kill();server.wait()
