<?php
/** Test fixture only. Never copy to a real site. */
namespace {
    define('B_PROLOG_INCLUDED', true);
    define('SITE_ID','s1');
    require $_SERVER['DOCUMENT_ROOT'].'/fixtures/basket-stubs.php';
    require $_SERVER['DOCUMENT_ROOT'].'/local/modules/sportmatrix.shop/lib/basketservice.php';
}
namespace Bitrix\Main {
    class Request {
        public function isPost(): bool { return $_SERVER['REQUEST_METHOD']==='POST'; }
        public function getPost($key) { return $_POST[$key]??null; }
    }
    class Session {
        public array $values=[];
        public function set($key,$value):void { $this->values[$key]=$value; }
    }
    class Context {
        public function getRequest(): Request {return new Request;}
    }
    class Application {
        private static ?Application $instance = null;
        private Session $session;
        private function __construct() {$this->session=new Session;}
        public static function getInstance():self {return self::$instance??=new self;}
        public function getContext():Context {return new Context;}
        public function getSession():Session {return $this->session;}
    }
}
namespace {
    function check_bitrix_sessid(): bool {return ($_POST['sessid']??null)==='test-token';}
    function AddMessage2Log($message,$module):void {}
    function LocalRedirect($url,$skip,$status):void {
        http_response_code(303);header('Location: '.$url);exit;
    }
    register_shutdown_function(function() {
        file_put_contents($_SERVER['DOCUMENT_ROOT'].'/.result.json',json_encode([
            'calls'=>\Bitrix\Catalog\Product\Basket::$calls,
            'saves'=>\Bitrix\Sale\Basket::$saves,
            'session'=>\Bitrix\Main\Application::getInstance()->getSession()->values,
        ],JSON_UNESCAPED_UNICODE));
    });
}
