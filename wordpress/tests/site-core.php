<?php
// KWComment MODULO: Comprueba con datos sintéticos la validación de los catálogos JSON.
define('ABSPATH', __DIR__);
function add_action($name,$callback) {}
require __DIR__.'/../site-core/includes/catalogs.php';
function check($test,$message) { if (!$test) { fwrite(STDERR,$message.PHP_EOL); exit(1); } }
$types=['apps'=>'aplicaciones','anuncios'=>'anuncios','colaboraciones'=>'colaboraciones'];
foreach ($types as $type=>$key) {
    $data=json_decode(file_get_contents(__DIR__.'/../../'.$type.'.json'),true);
    check(kwj_valid($type,$data),"Invalid public catalog: ".$type);
    $bad=$data;
    $bad[$key][0]['categoria']=[];
    check(!kwj_valid($type,$bad),"Malformed category accepted");
    $bad=$data;
    $bad[$key][0]['contenido']=[['tipo'=>'parrafo','html'=>[]]];
    check(!kwj_valid($type,$bad),"Malformed content accepted");
}
echo "PASS catalog validation: 9 checks".PHP_EOL;
