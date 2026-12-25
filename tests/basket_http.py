"""Call actual public /personal/cart/add/ over HTTP with isolated mock prolog."""
import http.client,json,os,pathlib,shutil,socket,subprocess,tempfile,time,urllib.parse
pkg=pathlib.Path(__file__).resolve().parent.parent
php=os.environ.get('SM_PHP','php')
with tempfile.TemporaryDirectory(prefix='sm23-http-') as tmp:
    root=pathlib.Path(tmp)
    shutil.copytree(pkg/'site',root,dirs_exist_ok=True)
    (root/'fixtures').mkdir()
    shutil.copy(pkg/'tests/basket-stubs.php',root/'fixtures')
    p=root/'bitrix/modules/main/include/prolog_before.php';p.parent.mkdir(parents=True)
    shutil.copy(pkg/'tests/basket-http-prolog.php',p)
    with socket.socket() as s:
        s.bind(('127.0.0.1',0))
        port=s.getsockname()[1]
    server=subprocess.Popen([php,'-n','-S',f'127.0.0.1:{port}','-t',str(root)],stdout=subprocess.PIPE,stderr=subprocess.PIPE)
    try:
        for i in range(50):
            try:
                with socket.create_connection(('127.0.0.1',port),timeout=.1): break
            except OSError: time.sleep(.1)
        else: raise RuntimeError('PHP server failed')
        def request(method,data,expect):
            marker=root/'.result.json'
            if marker.exists(): marker.unlink()
            c=http.client.HTTPConnection('127.0.0.1',port,timeout=5)
            body=urllib.parse.urlencode(data)
            c.request(method,'/personal/cart/add/',body=body if method=='POST' else None,headers={'Content-Type':'application/x-www-form-urlencoded'})
            response=c.getresponse()
            body=response.read().decode()
            assert response.status==expect, (response.status,body)
            if expect==303: assert response.getheader('Location')=='/personal/cart/'
            c.close()
            for i in range(50):
                if marker.exists():
                    try: return json.loads(marker.read_text())
                    except json.JSONDecodeError: pass
                time.sleep(.02)
            raise RuntimeError('No mock provider result')
        valid={'sessid':'test-token','parent_id':'20','product_id':'21','quantity':'2'}
        state=request('GET',{},405);assert not state['calls'] and not state['saves']
        state=request('POST',{**valid,'sessid':'bad'},403);assert not state['calls'] and not state['saves']
        state=request('POST',{**valid,'product_id':'10'},303);assert not state['calls'] and not state['saves'];assert state['session']['SM_BASKET_MESSAGE']['type']=='error'
        state=request('POST',{**valid,'quantity[]':'2'},303);assert not state['calls'] and not state['saves'];assert state['session']['SM_BASKET_MESSAGE']['type']=='error'
        state=request('POST',{**valid,'price':'1','currency':'USD','fuser_id':'999','site_id':'s2'},303)
        assert state['calls']==[[{'PRODUCT_ID':21,'QUANTITY':2},{'SITE_ID':'s1'}]] and state['saves']==1
        assert state['session']['SM_BASKET_MESSAGE']['type']=='success'
        print('HTTP TESTS OK: GET 405, bad token 403, wrong SKU/invalid quantity rejected, price and FUSER override ignored, valid SKU saved by mock and fixed redirect.')
    finally:
        server.terminate()
        try:server.wait(5)
        except subprocess.TimeoutExpired:server.kill();server.wait()
