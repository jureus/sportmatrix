<?php
namespace {
    define('B_PROLOG_INCLUDED',true);
    define('SITE_ID','s1');
    require $_SERVER['DOCUMENT_ROOT'].'/fixtures/service-stubs.php';
    require $_SERVER['DOCUMENT_ROOT'].'/local/modules/sportmatrix.shop/lib/favoriteservice.php';
    require $_SERVER['DOCUMENT_ROOT'].'/local/modules/sportmatrix.shop/lib/feedbackservice.php';
    require $_SERVER['DOCUMENT_ROOT'].'/local/modules/sportmatrix.shop/lib/basketservice.php';
    require $_SERVER['DOCUMENT_ROOT'].'/local/modules/sportmatrix.shop/lib/formtoken.php';
}
namespace Bitrix\Main {
    class Loader{public static function includeModule($id):bool{return true;}}
    class Request {
        public function isPost():bool{return $_SERVER['REQUEST_METHOD']==='POST';}
        public function getPost($key){return $_POST[$key]??null;}
    }
    class Context{public function getRequest():Request{return new Request;}}
    class Application {
        private static ?Application $instance=null;
        private \MockSession $session;
        private function __construct(){$this->session=new \MockSession;}
        public static function getInstance():self{return self::$instance??=new self;}
        public function getContext():Context{return new Context;}
        public function getSession():\MockSession{return $this->session;}
    }
}
namespace {
    class MockUser {
        public function IsAuthorized():bool{return $this->GetID()>0;}
        public function GetID():int{return (int)($_SERVER['HTTP_X_TEST_USER']??0);}
        public function IsAdmin():bool{return $this->GetID()===1;}
    }
    class MockApplication {
        public function SetTitle($title):void{}
    }
    $USER=new MockUser;$APPLICATION=new MockApplication;
    function bitrix_sessid_post($name='sessid'){return '<input type="hidden" name="'.$name.'" id="'.$name.'" value="test-token">';}
    function check_bitrix_sessid():bool{return ($_POST['sessid']??null)==='test-token';}
    function LocalRedirect($url,$skip,$status):void{http_response_code(303);header('Location: '.$url);exit;}
    function AddMessage2Log($message,$module):void{}
    if (str_starts_with($_SERVER['REQUEST_URI'],'/sportmatrix-admin/')) {
        \SportMatrix\Shop\FeedbackTable::$rows=[['ID'=>1,'USER_ID'=>0,'NAME'=>'<script>bad</script>','EMAIL'=>'student@example.test','MESSAGE'=>'<b>bad</b>','CREATED_AT'=>'2026-12-25']];
    }
    register_shutdown_function(function(){
        file_put_contents($_SERVER['DOCUMENT_ROOT'].'/.result.json',json_encode([
            'favorites'=>\SportMatrix\Shop\FavoriteTable::$rows,
            'feedback'=>\SportMatrix\Shop\FeedbackTable::$rows,
            'reads'=>\SportMatrix\Shop\FeedbackTable::$reads,
            'session'=>\Bitrix\Main\Application::getInstance()->getSession()->values,
        ],JSON_UNESCAPED_UNICODE));
    });
}
