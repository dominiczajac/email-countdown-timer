<?php
/** Public read-only presentation: raster glyphs, never downloadable font files. */
if ( ! defined( 'ABSPATH' ) ) exit;
final class Email_Countdown_Timer_Frame {
    public static function url( string $id, bool $paused = false ): string {
        return add_query_arg( array( 'ecd_action'=>'frame', 'ecd'=>$id, 'paused'=>$paused ? '1' : '0' ), home_url( '/' ) );
    }

    public static function transparent_url( string $id ): string {
        return add_query_arg( 'transparent', '1', self::url( $id ) );
    }

    private static function image_url( string $id, string $mode, bool $transparent ): string {
        $args = array( 'ecd_action' => 'render', 'ecd' => $id, 'mode' => $mode );
        if ( $transparent ) {
            $args['transparent'] = '1';
        }
        return add_query_arg( $args, home_url( '/' ) );
    }

    public static function dimensions( array $raw ): array {
        try {
            $c = Email_Countdown_Timer_Config::normalize( $raw );
            $now = time();
            $deadline = Email_Countdown_Timer_Config::deadline($c, $now);
            $box = (new Email_Countdown_Timer_Renderer())->measure( $c, $deadline, Email_Countdown_Timer_Config::snapshot_time($c, $deadline, $now) );
            return array( 'width'=>$box['width'], 'height'=>max(160, $box['height'] + 100) );
        } catch ( Throwable $error ) { return array('width'=>600,'height'=>160); }
    }

    private static function png( $image ): string {
        ob_start();
        try { if (!imagepng($image)) throw new RuntimeException('PNG unavailable.'); return 'data:image/png;base64,'.base64_encode((string)ob_get_contents()); }
        finally { ob_end_clean(); }
    }

    private static function sprite( string $text, int $size, ?string $font, string $color, ?string $bg, int $bitmap ): array {
        if ($font) {
            $box = imagettfbbox($size, 0, $font, $text);
            if ($box === false) throw new RuntimeException('Font metrics unavailable.');
            $minx=min($box[0],$box[2],$box[4],$box[6]); $miny=min($box[1],$box[3],$box[5],$box[7]);
            $w=max($box[0],$box[2],$box[4],$box[6])-$minx+2; $h=max($box[1],$box[3],$box[5],$box[7])-$miny+2;
        } else { $w=strlen($text)*imagefontwidth($bitmap)+2; $h=imagefontheight($bitmap)+2; $minx=0; $miny=0; }
        Email_Countdown_Timer_Config::checkCanvas($w,$h);
        $im=imagecreatetruecolor($w,$h);
        $alloc=static function($hex) use($im) { $hex=ltrim($hex,'#'); if(strlen($hex)===3) $hex=$hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2]; return imagecolorallocate($im,hexdec(substr($hex,0,2)),hexdec(substr($hex,2,2)),hexdec(substr($hex,4,2))); };
        Email_Countdown_Timer_Renderer::fill_background( $im, $bg );
        $ink=$alloc($color);
        if($text!=='') {
            if($font) imagettftext($im,$size,0,1-$minx,1-$miny,$ink,$font,$text);
            else imagestring($im,$bitmap,1,1,$text,$ink);
        }
        return array('uri'=>self::png($im),'w'=>$w,'h'=>$h);
    }

    public static function payload( string $id, array $raw, ?int $now = null, bool $transparent = false ): array {
        $c=Email_Countdown_Timer_Config::normalize($raw); $now=$now ?? time(); $deadline=Email_Countdown_Timer_Config::deadline($c,$now);
        $now=Email_Countdown_Timer_Config::snapshot_time($c,$deadline,$now);
        if ( $transparent ) $c['bg'] = null;
        if(!function_exists('imagecreatetruecolor')) throw new RuntimeException('GD unavailable.');
        $renderer=new Email_Countdown_Timer_Renderer(); $box=$renderer->measure($c,$deadline,$now);
        $labelText=Email_Countdown_Timer_Config::labels($c);
        $hasLabels=Email_Countdown_Timer_Config::has_labels($labelText);
        $font=$box['font']; $digits=array(); $labels=array(); $dw=0; $dh=0; $lh=0; $pixels=0;
        foreach(str_split('0123456789:') as $char) {
            $s=self::sprite($char,$c['size_digit'],$font,$c['dc'],$c['bg'],5); $digits[$char]=$s;
            if($char!==':') $dw=max($dw,$s['w']); $dh=max($dh,$s['h']); $pixels+=$s['w']*$s['h'];
        }
        if ($hasLabels) {
            foreach($labelText as $text) {
                $s=self::sprite($text,$c['size_label'],$font,$c['lc'],$c['bg'],3); $labels[]=$s; $lh=max($lh,$s['h']); $pixels+=$s['w']*$s['h'];
            }
        }
        if($pixels>2400000) throw new RuntimeException('Glyph budget exceeded.');
        $remaining=max(0,$deadline-$now); $dayDigits=max(2,strlen((string)intdiv($remaining,86400))); $cols=array();
        for($i=0;$i<4;$i++) $cols[]=max($labels[$i]['w']??0,($i===0?$dayDigits:2)*$dw);
        $width=max($box['width'],array_sum($cols)+3*(20+$digits[':']['w'])+20); $gap=$hasLabels?($font?10:5):0; $height=$dh+$lh+$gap+20;
        $scale=min(1,$box['width']/$width,$box['height']/$height);
        $logical_width=$width; $logical_height=$height; $width=$box['width']; $height=$box['height'];
        return array('deadline'=>$deadline,'remaining'=>$remaining,'hideDays'=>(bool)$c['hide_days'],'w'=>$width,'h'=>$height,'logicalW'=>$logical_width,'logicalH'=>$logical_height,'scale'=>$scale,'gap'=>$gap,'dw'=>$dw,'dh'=>$dh,'cols'=>$cols,'digits'=>$digits,'labels'=>$labels,'bg'=>$c['bg'],
            'fallback'=>'data:image/png;base64,'.base64_encode($renderer->render_static($c,$deadline,$now,'png')),
            'end'=>empty($c['expiry_image_id'])?'':self::image_url($id,'end',$transparent));
    }

    /** No glyph generation when a server cannot safely serialize cache misses. */
    private static function text_payload(string $id, array $c, bool $transparent): array {
        $now=time(); $deadline=Email_Countdown_Timer_Config::deadline($c,$now);
        $now=Email_Countdown_Timer_Config::snapshot_time($c,$deadline,$now);
        $box=(new Email_Countdown_Timer_Renderer())->measure($c,$deadline,$now);
        $labelText=Email_Countdown_Timer_Config::labels($c);
        $labels=Email_Countdown_Timer_Config::has_labels($labelText)?array_values($labelText):array();
        $col=max(1,($box['width']-110)/4); $dh=max(1,$box['height']-($labels?35:20));
        return array('text'=>true,'deadline'=>$deadline,'remaining'=>max(0,$deadline-$now),'hideDays'=>(bool)$c['hide_days'],'w'=>$box['width'],'h'=>$box['height'],'logicalW'=>$box['width'],'logicalH'=>$box['height'],'scale'=>1,'gap'=>5,'dh'=>$dh,'dw'=>$col/2,'cols'=>array($col,$col,$col,$col),'digits'=>array(':' => array('w'=>10)),'labels'=>$labels,'bg'=>$transparent?null:$c['bg'],'dc'=>$c['dc'],'lc'=>$c['lc'],
            'fallback'=>self::image_url($id,'static',$transparent),
            'end'=>empty($c['expiry_image_id'])?'':self::image_url($id,'end',$transparent));
    }

    /** One reusable cache slot per timer and background mode, never per visitor. */
    private static function cache_entry(string $key, bool $fresh = false) {
        if ($fresh && wp_using_ext_object_cache()) {
            return wp_cache_get($key, 'transient', true);
        }
        if ($fresh) {
            // Clear only request-local Options API lookup caches. Keep the
            // completed transient another lock owner may just have published.
            wp_cache_delete('_transient_'.$key, 'options');
            wp_cache_delete('_transient_timeout_'.$key, 'options');
            wp_cache_delete('notoptions', 'options');
        }
        return get_transient($key);
    }

    private static function cached_payload(string $id, array $raw, bool $transparent): array {
        require_once __DIR__.'/class-email-countdown-timer-render-lock.php';
        $c=Email_Countdown_Timer_Config::normalize($raw); unset($c['alt']);
        $now=time(); $deadline=Email_Countdown_Timer_Config::deadline($c,$now); $font=Email_Countdown_Timer_Config::fontPath($c['font']);
        $snapshot=Email_Countdown_Timer_Config::snapshot_time($c,$deadline,$now);
        $signature=hash('sha256',serialize(array($c,$font,$font?filemtime($font):0,EMAIL_COUNTDOWN_TIMER_VERSION,max(2,strlen((string)intdiv(max(0,$deadline-$snapshot),86400))),$now>=$deadline,
            ($c['schedule_mode']??'')==='evergreen'?0:$deadline)));
        $key='ecd_v1211_'.hash('sha256',$id.($transparent?'|frame-transparent':'|frame'));
        $entry=self::cache_entry($key);
        if(is_array($entry) && ($entry['signature']??'')===$signature && isset($entry['data'])) { header('X-Email-Countdown-Frame-Cache: hit'); return $entry['data']; }
        $limit=(int)apply_filters('email_countdown_timer_cache_entry_max_bytes',0);
        $limit=$limit>0?min($limit,262144):262144;
        if($limit<4096) { header('X-Email-Countdown-Frame-Cache: degraded'); return self::text_payload($id,$c,$transparent); }
        $attempt=Email_Countdown_Timer_Render_Lock::attempt($key,1); $lock=$attempt['lock'];
        if($lock===null) { header('X-Email-Countdown-Frame-Cache: degraded'); return self::text_payload($id,$c,$transparent); }
        try {
            $entry=self::cache_entry($key,true);
            if(is_array($entry) && ($entry['signature']??'')===$signature && isset($entry['data'])) { header('X-Email-Countdown-Frame-Cache: hit'); return $entry['data']; }
            $data=self::payload($id,$c,$now,$transparent);
            if(!$lock->owns()) throw new RuntimeException('Frame render lock lost.');
            $entry=array('signature'=>$signature,'data'=>$data);
            if(strlen(serialize($entry))>$limit) { $data=self::text_payload($id,$c,$transparent); $entry=array('signature'=>$signature,'data'=>$data); }
            $stored=strlen(serialize($entry))<=$limit && set_transient($key,$entry,60);
            header('X-Email-Countdown-Frame-Cache: '.($stored?'miss':'uncached'));
            return $data;
        } finally { $lock->release(); }
    }

    public static function document( string $id, array $raw, bool $paused = false, bool $transparent = false ): string {
        $data=self::cached_payload($id,$raw,$transparent); $data['paused']=$paused;
        $mode = $raw['schedule_mode'] ?? 'fixed';
        if ( 'evergreen' === $mode ) {
            // Sandboxed previews can show a sample but share no visitor storage.
            $data['deadline'] = Email_Countdown_Timer_Config::deadline( $raw );
        }
        if ( 'sent' === $mode ) $data['notBefore'] = $data['deadline'] - (int) $raw['duration_minutes'] * 60;
        $data['rollover'] = in_array( $mode, array( 'repeat', 'dates' ), true )
            && Email_Countdown_Timer_Config::deadline( $raw, $data['deadline'] ) > $data['deadline'];
        if ( $data['rollover'] ) $data['serverNow'] = time();
        // Promo bar digits can update instantly without transitions or moving elements.
        $data['updateWithReducedMotion']=$transparent;
        if($data['deadline']<=time() && $data['end']!=='') $data['fallback']=self::image_url($id,'static',$transparent);
        $fallback=$data['fallback']; unset($data['fallback']);
        $alt=Email_Countdown_Timer_Config::alt($raw,__('Countdown','tickloom-countdown-timers'));
        $spokenDeadline = in_array($mode, ['repeat', 'dates', 'sent'], true)
            ? (new DateTimeImmutable('@'.$data['deadline']))->setTimezone(new DateTimeZone(Email_Countdown_Timer_Config::text($raw,'tz') ?: 'Europe/Warsaw'))->format('Y-m-d H:i:s P')
            : Email_Countdown_Timer_Config::text($raw,'deadline');
        $nonce=base64_encode(random_bytes(18));
        header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; style-src 'nonce-$nonce'; img-src 'self' data:; frame-ancestors *; base-uri 'none'; form-action 'none'; sandbox allow-scripts");
        header_remove('X-Frame-Options');
        ob_start(); ?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo esc_html__('Countdown timer','tickloom-countdown-timers'); ?></title>
<style nonce="<?php echo esc_attr($nonce); ?>">html,body{margin:0;padding:0;background:transparent;font:13px system-ui,sans-serif}main{text-align:center}canvas,img{display:block;max-width:100%;height:auto;margin:auto}[hidden]{display:none!important}.sr{position:absolute;top:0;left:0;margin:0;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}</style></head><body><main>
<?php if ( 'evergreen' === $mode ) : ?>
<p id="ect-frame-fallback"><?php echo esc_html__('Evergreen preview. Use a block or shortcode to start a timer in each visitor’s browser.','tickloom-countdown-timers'); ?></p>
<?php else : ?>
<img id="ect-frame-fallback" src="<?php echo esc_attr($fallback); ?>" alt="<?php echo esc_attr($alt); ?>">
<?php endif; ?>
<canvas id="ect-frame-canvas" width="<?php echo esc_attr((string)$data['w']); ?>" height="<?php echo esc_attr((string)$data['h']); ?>" role="img" aria-label="<?php echo esc_attr($alt); ?>" hidden></canvas>
<?php if ( 'evergreen' !== $mode ) : ?>
<p class="sr"><?php echo esc_html__('Deadline:','tickloom-countdown-timers').' '.esc_html($spokenDeadline).' '.esc_html(Email_Countdown_Timer_Config::text($raw,'tz')); ?></p>
<?php endif; ?>
<script type="application/json" id="ect-frame-data"><?php echo wp_json_encode($data, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON is hex escaped for this inert data element. ?></script>
<script nonce="<?php echo esc_attr($nonce); ?>" src="<?php echo esc_url(add_query_arg('ver',EMAIL_COUNTDOWN_TIMER_VERSION,plugins_url('assets/frame.js',EMAIL_COUNTDOWN_TIMER_FILE))); ?>"></script></main></body></html>
<?php return (string)ob_get_clean();
    }

    private static function failure(int $status, bool $head): void {
        status_header($status);
        if($head) return;
        $nonce=base64_encode(random_bytes(18));
        header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; frame-ancestors *; base-uri 'none'; form-action 'none'; sandbox allow-scripts");
        echo '<p role="alert">'.esc_html__('Countdown is temporarily unavailable.','tickloom-countdown-timers').'</p><script nonce="'.esc_attr($nonce).'">function reply(){window.parent.postMessage({type:"ecd-frame-status",ready:false},"*");}window.addEventListener("message",function(e){if(e.source===window.parent && e.data && e.data.type==="ecd-frame-ping")reply();});reply();</script>';
    }

    public static function listen(): void {
        if(Email_Countdown_Timer_Config::public_action()!=='frame') return;
        while(ob_get_level()>0) { $buffer=ob_get_status(); if(!(($buffer['flags']??0)&PHP_OUTPUT_HANDLER_REMOVABLE)) break; ob_end_clean(); }
        header('Content-Type: text/html; charset=UTF-8'); header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, no-transform'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: no-referrer');
        header_remove('X-Frame-Options'); header("Content-Security-Policy: default-src 'none'; frame-ancestors *; base-uri 'none'; form-action 'none'; sandbox allow-scripts");
        $method=Email_Countdown_Timer_Config::request_method('GET');
        if(!in_array($method,array('GET','HEAD'),true)) { header('Allow: GET, HEAD'); status_header(405); exit; }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput -- request_id unslashes, sanitizes and requires a canonical timer ID.
        $id=Email_Countdown_Timer_Config::request_id($_GET['ecd'] ?? null, true);
        $timers=get_option('easy_countdown_timers',array());
        if($id==='' || !is_array($timers) || !isset($timers[$id]) || !is_array($timers[$id])) { self::failure(404,$method==='HEAD'); exit; }
        if ( ($timers[$id]['schedule_mode'] ?? '') === 'shipping' ) { self::failure(404, $method === 'HEAD'); exit; }
        try {
            if($method==='HEAD') { Email_Countdown_Timer_Config::normalize($timers[$id]); if(!function_exists('imagecreatetruecolor')) throw new RuntimeException('GD unavailable.'); exit; }
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only initial playback preference, not saved configuration.
            $paused=isset($_GET['paused']) && $_GET['paused']==='1';
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Boolean presentation flag for public, read-only frame requests.
            $transparent=isset($_GET['transparent']) && is_string($_GET['transparent']) && sanitize_text_field(wp_unslash($_GET['transparent']))==='1';
            $html=self::document($id,$timers[$id],$paused,$transparent);
            if($method!=='HEAD') echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Complete document escapes text/attributes and uses hex-encoded JSON above.
        } catch(Throwable $error) { self::failure(503,$method==='HEAD'); }
        exit;
    }
}
