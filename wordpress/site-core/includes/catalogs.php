<?php
/** KWComment Módulo de catálogos KathWare — adaptación del núcleo JSON existente. */
defined('ABSPATH') || exit;
if (!function_exists('kwj_get')) {
    function kwj_fetch($file) {
        if (!in_array($file, ['version.json','apps.json','anuncios.json','colaboraciones.json'], true)) return null;
        $response = wp_safe_remote_get('https://raw.githubusercontent.com/KathWare/KathWare-Jsons/main/'.$file, [
            'timeout'=>8, 'redirection'=>0, 'limit_response_size'=>2000001, 'headers'=>['Accept'=>'application/json']
        ]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response)!==200) return null;
        $body=wp_remote_retrieve_body($response);
        if (strlen($body)>2000000) return null;
        $json=json_decode($body,true);
        return json_last_error()===JSON_ERROR_NONE && is_array($json) ? $json : null;
    }
    function kwj_manifest() {
        $cached=get_transient('kwj_manifest_1');
        if (is_array($cached)) return $cached;
        $new=kwj_fetch('version.json');
        if (isset($new['recursos']) && is_array($new['recursos'])) {
            update_option('kwj_manifest_last_1',$new,false);
            set_transient('kwj_manifest_1',$new,15*MINUTE_IN_SECONDS);
            return $new;
        }
        $stale=get_option('kwj_manifest_last_1',[]);
        $stale=is_array($stale)?$stale:[];
        set_transient('kwj_manifest_1',$stale,MINUTE_IN_SECONDS);
        return $stale;
    }
    function kwj_valid($type,$data) {
        $names=['apps'=>'aplicaciones','anuncios'=>'anuncios','colaboraciones'=>'colaboraciones'];
        $schemas=['apps'=>'kathware-apps/v1','anuncios'=>'kathware-anuncios/v1','colaboraciones'=>'kathware-colaboraciones/v1'];
        if (!isset($names[$type]) || !is_array($data)) return false;
        $key=$names[$type];
        if (($data['esquema']??'')!==$schemas[$type] ||
            !isset($data['categorias'],$data[$key]) ||
            !is_array($data['categorias']) || !is_array($data[$key]) ||
            !$data['categorias'] || !$data[$key]) return false;
        $categories=[]; $seen=[];
        foreach ($data['categorias'] as $category) {
            if (!is_array($category) || !is_string($category['id']??null) ||
                !preg_match('/^[a-zA-Z0-9_-]+$/D',$category['id']) ||
                !is_string($category['titulo']??null) || isset($categories[$category['id']]) ||
                (isset($category['descripcion']) && !kwj_string_list($category['descripcion']))) return false;
            $categories[$category['id']]=true;
        }
        foreach ($data[$key] as $item) {
            if (!is_array($item) || !is_string($item['id']??null) ||
                !preg_match('/^[a-zA-Z0-9_-]+$/D',$item['id']) ||
                isset($seen[$item['id']]) ||
                !is_string($item['categoria']??null) || !isset($categories[$item['categoria']]) ||
                !kwj_valid_blocks($item['contenido']??null) ||
                !is_string($item[$type==='apps'?'nombre':'titulo']??null)) return false;
            if (isset($item['enlaces'])) {
                if (!is_array($item['enlaces'])) return false;
                foreach ($item['enlaces'] as $link) {
                    if (!is_array($link) || !is_string($link['url']??null) || !is_string($link['texto']??null)) return false;
                }
            }
            foreach (['tipo','etiqueta','titulo_url'] as $optional) {
                if (isset($item[$optional]) && !is_string($item[$optional])) return false;
            }
            if (isset($item['orden']) && !is_numeric($item['orden'])) return false;
            $seen[$item['id']]=true;
        }
        if (isset($data['introduccion']) && !kwj_string_list($data['introduccion'])) return false;
        if (isset($data['titulo']) && !is_string($data['titulo'])) return false;
        if (isset($data['contacto']) && (!is_array($data['contacto']) ||
            !is_string($data['contacto']['titulo']??null) ||
            !kwj_string_list($data['contacto']['contenido']??null))) return false;
        return true;
    }
    function kwj_string_list($items) {
        if (!is_array($items)) return false;
        foreach ($items as $value) if (!is_string($value)) return false;
        return true;
    }
    function kwj_valid_blocks($blocks) {
        if (!is_array($blocks)) return false;
        foreach ($blocks as $block) {
            if (!is_array($block)) return false;
            $kind=$block['tipo']??'';
            if ($kind==='parrafo' && is_string($block['html']??null)) continue;
            if ($kind==='lista' && kwj_string_list($block['elementos']??null)) continue;
            return false;
        }
        return true;
    }
    function kwj_get($type) {
        $files=['apps'=>'apps.json','anuncios'=>'anuncios.json','colaboraciones'=>'colaboraciones.json'];
        if (!isset($files[$type])) return null;
        $manifest=kwj_manifest();
        $version=$manifest['recursos'][$type]['version']??'';
        $saved=get_option('kwj_last_good_1_'.$type,[]);
        $previous=isset($saved['data']) && kwj_valid($type,$saved['data']) ? $saved['data'] : null;
        if ($previous && (!$version || ($saved['version']??'')===$version)) return $previous;
        if (get_transient('kwj_retry_1_'.$type)) return $previous;
        $fresh=kwj_fetch($files[$type]);
        if (kwj_valid($type,$fresh) && (!$version || ($fresh['version']??'')===$version)) {
            update_option('kwj_last_good_1_'.$type,
                ['version'=>$fresh['version']??'', 'data'=>$fresh],false);
            return $fresh;
        }
        set_transient('kwj_retry_1_'.$type,1,2*MINUTE_IN_SECONDS);
        return $previous;
    }
    function kwj_order($items) {
        usort($items, static function($a,$b) {
            $cmp=((int)($a['orden']??0))<=>((int)($b['orden']??0));
            return $cmp ?: strcmp((string)($a['id']??''),(string)($b['id']??''));
        });
        return $items;
    }
    function kwj_inline($source) {
        return wp_kses((string)$source, [
            'a'=>['href'=>true,'title'=>true,'rel'=>true],
            'strong'=>[], 'em'=>[], 'b'=>[], 'i'=>[], 'small'=>[],
            'span'=>['lang'=>true], 'abbr'=>['title'=>true], 'code'=>[], 'br'=>[]
        ]);
    }
    function kwj_blocks($blocks,$promotion=false) {
        $html='';
        foreach ($blocks as $index=>$block) {
            if (!is_array($block)) continue;
            if (($block['tipo']??'')==='parrafo') {
                $body=(string)($block['html']??'');
                $class=$promotion && $index===0 ? ' class="kw-promocion-label"' :
                    ($promotion && stripos($body,'<small>')!==false ? ' class="kw-promocion-aviso"' : '');
                $html.='<p'.$class.'>'.kwj_inline($body).'</p>';
            } elseif (($block['tipo']??'')==='lista' && is_array($block['elementos']??null)) {
                $tag=!empty($block['ordenada'])?'ol':'ul';
                $html.='<'.$tag.'>';
                foreach ($block['elementos'] as $value) $html.='<li>'.kwj_inline($value).'</li>';
                $html.='</'.$tag.'>';
            }
        }
        return $html;
    }
    function kwj_card($item,$type,$rotation=false) {
        if ($type==='apps') {
            $html='<article class="app"><h3 id="'.esc_attr($item['id']).'">'.esc_html($item['nombre']).'</h3>';
            $html.=kwj_blocks($item['contenido']??[]);
            if (!empty($item['enlaces'])) {
                $html.='<ul>';
                foreach ($item['enlaces'] as $link) {
                    if (!is_array($link) || empty($link['url']) || empty($link['texto'])) continue;
                    $external=!empty($link['externo']);
                    $rel=array_values(array_filter((array)($link['rel']??[]),
                        static function($x){return in_array($x,['noopener','noreferrer','sponsored','nofollow'],true);}));
                    if ($external && !in_array('noopener',$rel,true)) $rel[]='noopener';
                    $html.='<li><a href="'.esc_url($link['url']).'"'.
                        ($external?' target="_blank"':'').
                        ($rel?' rel="'.esc_attr(implode(' ',$rel)).'"':'').'>'.
                        esc_html($link['texto']).'</a></li>';
                }
                $html.='</ul>';
            }
            return $html.'</article>';
        }
        $id=$rotation?'':' id="'.esc_attr($item['id']).'"';
        $html='<article'.$id.' class="kw-promocion" data-kw-type="'.
            esc_attr($item['tipo']??'colaboracion').'" data-kw-label="'.
            esc_attr($item['etiqueta']??'').'">';
        // KWComment En anuncios el primer bloque ya es el rótulo; en colaboraciones
        // KWComment el JSON guarda el rótulo solo en "etiqueta".
        if ($type==='anuncios') {
            $label=kwj_blocks(array_slice($item['contenido']??[],0,1),true);
            $rest=kwj_blocks(array_slice($item['contenido']??[],1),false);
        } else {
            $label='<p class="kw-promocion-label"><strong>'.
                esc_html($item['etiqueta']??'Colaboración').'</strong></p>';
            $rest=kwj_blocks($item['contenido']??[],false);
        }
        // KWComment Marcar aviso afiliado incluso si es un bloque posterior.
        $rest=preg_replace('/<p>(<small>.*?<\/small>)<\/p>/s','<p class="kw-promocion-aviso">$1</p>',$rest);
        $title=esc_html($item['titulo']??'');
        if (!empty($item['titulo_url'])) {
            $title='<a href="'.esc_url($item['titulo_url']).'">'.$title.'</a>';
        }
        return $html.$label.'<h3>'.$title.'</h3>'.$rest.'</article>';
    }
    function kwj_catalog($type) {
        $data=kwj_get($type);
        if (!$data) return '<p role="status">El catálogo no está disponible temporalmente.</p>';
        $collections=['apps'=>'aplicaciones','anuncios'=>'anuncios','colaboraciones'=>'colaboraciones'];
        $container=['apps'=>'apps-source','anuncios'=>'kw-recomendaciones-source','colaboraciones'=>'kw-colaboraciones-source'];
        $html=$type==='apps'?'':'<h2>'.esc_html($data['titulo']??'').'</h2>';
        $intros=(array)($data['introduccion']??[]);
        if ($type==='apps') {
            if (!empty($intros[0])) $html.='<p>'.kwj_inline(array_shift($intros)).'</p>';
            $html.='<h2>Catálogo de Apps</h2>';
        }
        foreach ($intros as $line) $html.='<p>'.kwj_inline($line).'</p>';
        $html.='<div id="'.esc_attr($container[$type]).'">';
        $records=kwj_order($data[$collections[$type]]);
        foreach (kwj_order($data['categorias']) as $category) {
            $html.='<h2 id="'.esc_attr($category['id']).'">'.esc_html($category['titulo']).'</h2>';
            foreach (($category['descripcion']??[]) as $line) $html.='<p>'.kwj_inline($line).'</p>';
            foreach ($records as $record) {
                if (($record['categoria']??'')===$category['id'] && ($record['activa']??true)!==false) {
                    $html.=kwj_card($record,$type);
                }
            }
        }
        $html.='</div>';
        if ($type==='colaboraciones' && !empty($data['contacto'])) {
            $html.='<h2>'.esc_html($data['contacto']['titulo']??'Contacto').'</h2>';
            foreach (($data['contacto']['contenido']??[]) as $line) $html.='<p>'.kwj_inline($line).'</p>';
        }
        return $html;
    }
    function kwj_rest_cards($request) {
        $mode=$request['tipo'];
        $cards=[];
        if ($mode==='apps') {
            $data=kwj_get('apps');
            if ($data) foreach (kwj_order($data['aplicaciones']) as $entry) {
                if (($entry['activa']??true)!==false)
                    $cards[]=['id'=>$entry['id'],'html'=>kwj_card($entry,'apps')];
            }
        } else {
            foreach (['anuncios','colaboraciones'] as $type) {
                $data=kwj_get($type);
                if (!$data) continue;
                foreach ($data[$type] as $entry) {
                    if (($entry['activa']??true)===false ||
                        ($entry['mostrar_en_promociones']??true)===false ||
                        ($type==='colaboraciones' && ($entry['categoria']??'')==='transferencias')) continue;
                    $cards[]=[
                        'id'=>$entry['id'],
                        'html'=>kwj_card($entry,$type,true),
                        'enlace'=>$type==='anuncios'?'/anuncios/':'/apoya-kathware/',
                        'textoEnlace'=>$type==='anuncios'?'Ver todas las recomendaciones de KathWare':
                            'Ver todas las formas de apoyar KathWare'
                    ];
                }
            }
        }
        $response=new WP_REST_Response(['items'=>$cards],200);
        $response->header('Cache-Control','no-store, no-cache, must-revalidate');
        return $response;
    }
    add_action('rest_api_init',static function() {
        register_rest_route('kathware/v1','/tarjetas/(?P<tipo>apps|promociones)',[
            'methods'=>'GET', 'callback'=>'kwj_rest_cards',
            'permission_callback'=>'__return_true'
        ]);
    });
}
