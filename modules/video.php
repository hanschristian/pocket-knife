<?php
/**
 * Videos, [pocket_video url="..."]: a file, with the player of the browser, or
 * the page of a video in another site, with the player of that site.
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'pocket_video', 'pknife_video' );

/**
 * Sites whose player has an address that follows from the one of the video:
 * name => pattern, address of the player and, if it is not 16/9, its shape.
 *
 * @return array[]
 */
function pknife_video_sites() {
	return array(
		'YouTube Shorts'   => array( '~youtube\.com/shorts/([\w-]{11})~', 'https://www.youtube-nocookie.com/embed/$1', '9/16' ),
		'YouTube'          => array( '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/(?!videoseries)|live/|v/)|youtu\.be/)([\w-]{11})~', 'https://www.youtube-nocookie.com/embed/$1' ),
		'YouTube (lists)'  => array( '~youtube\.com/(?:playlist|embed/videoseries)\?(?:.*&)?list=([\w-]+)~', 'https://www.youtube-nocookie.com/embed/videoseries?list=$1' ),
		'TMZ'              => array( '~(?:www\.)?tmz\.com/(?:watch|videos)/([\w-]+)~', 'https://share.tmz.com/videos/$1/' ),
		'TikTok'           => array( '~tiktok\.com/(?:@[\w.-]+/video|player/v1|embed(?:/v2)?)/(\d+)~', 'https://www.tiktok.com/player/v1/$1', '9/16' ),
		'Instagram'        => array( '~instagram\.com/(?:[\w.]+/)?(p|reel|reels|tv)/([\w-]+)~', 'https://www.instagram.com/$1/$2/embed/', '9/16' ),
		'Facebook'         => array( '~^(https?://(?:www\.|m\.)?(?:facebook\.com/(?:watch/?\?v=|reel/|share/[vr]/|[\w.-]+/videos/).+|fb\.watch/.+))$~', 'https://www.facebook.com/plugins/video.php?show_text=false&href=%1' ),
		'Vimeo'            => array( '~vimeo\.com/(?:video/|channels/[\w-]+/|groups/[\w-]+/videos/)?(\d+)(?:/(\w+)|\?h=(\w+))?~', 'https://player.vimeo.com/video/$1?dnt=1&h=$2$3' ),
		'Dailymotion'      => array( '~(?:dailymotion\.com/(?:embed/)?video/|dai\.ly/)([a-zA-Z0-9]+)~', 'https://geo.dailymotion.com/player.html?video=$1' ),
		'Twitch (clips)'   => array( '~(?:clips\.twitch\.tv/|twitch\.tv/\w+/clip/)([\w-]+)~', 'https://clips.twitch.tv/embed?clip=$1&parent=%host' ),
		'Twitch (videos)'  => array( '~twitch\.tv/videos/(\d+)~', 'https://player.twitch.tv/?video=$1&autoplay=false&parent=%host' ),
		'Twitch'           => array( '~^https?://(?:www\.)?twitch\.tv/(\w+)/?$~', 'https://player.twitch.tv/?channel=$1&autoplay=false&parent=%host' ),
		'Kick'             => array( '~^https?://(?:www\.)?kick\.com/([\w-]+)/?$~', 'https://player.kick.com/$1' ),
		'Streamable'       => array( '~streamable\.com/(?:e/)?(\w+)~', 'https://streamable.com/e/$1' ),
		'Odysee'           => array( '~odysee\.com/(?:\$/embed/)?(@[^/]+/[^/?]+)~', 'https://odysee.com/$/embed/$1' ),
		'BitChute'         => array( '~bitchute\.com/(?:video|embed)/(\w+)~', 'https://www.bitchute.com/embed/$1/' ),
		'Loom'             => array( '~loom\.com/(?:share|embed)/(\w+)~', 'https://www.loom.com/embed/$1' ),
		'Wistia'           => array( '~wistia\.(?:com|net)/(?:medias|embed/iframe)/(\w+)~', 'https://fast.wistia.net/embed/iframe/$1' ),
		'TED'              => array( '~ted\.com/talks/([\w-]+)~', 'https://embed.ted.com/talks/$1' ),
		'Internet Archive' => array( '~archive\.org/(?:details|embed)/([^/?&#]+)~', 'https://archive.org/embed/$1' ),
		'RTVE'             => array( '~rtve\.es/(?:(?:play/)?videos/.+?|drmn/embed/video)/(\d{5,})~', 'https://secure-embed.rtve.es/drmn/embed/video/$1' ),
		'Google Drive'     => array( '~drive\.google\.com/file/d/([\w-]+)~', 'https://drive.google.com/file/d/$1/preview' ),
		'Bilibili'         => array( '~bilibili\.com/video/(BV\w+)~', 'https://player.bilibili.com/player.html?bvid=$1&autoplay=0' ),
		'Niconico'         => array( '~nicovideo\.jp/watch/(\w+)~', 'https://embed.nicovideo.jp/watch/$1' ),
		'VK'               => array( '~(?:vk\.com|vkvideo\.ru)/.*?video(-?\d+)_(\d+)~', 'https://vk.com/video_ext.php?oid=$1&id=$2' ),
		'OK'               => array( '~ok\.ru/(?:video|videoembed)/(\d+)~', 'https://ok.ru/videoembed/$1' ),
		'Rutube'           => array( '~rutube\.ru/(?:video|play/embed|shorts)/(\w+)~', 'https://rutube.ru/play/embed/$1' ),
		'Coub'             => array( '~coub\.com/(?:view|embed)/(\w+)~', 'https://coub.com/embed/$1', '1/1' ),
		'PeerTube'         => array( '~^https?://([^/]+)/(?:w|videos/watch|videos/embed)/([\w-]{20,})~', 'https://$1/videos/embed/$2' ),
	);
}

/**
 * Player of an address of one of those sites.
 *
 * @param string $url Address.
 * @return array{frame?: string, shape?: string} Empty if it is not one of them.
 */
function pknife_video_known( $url ) {
	foreach ( pknife_video_sites() as $site ) {
		if ( preg_match( $site[0], $url, $match ) ) {
			$parts = array( '%host' => rawurlencode( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ), '%1' => rawurlencode( $match[1] ) );
			for ( $n = 1; $n < 4; $n++ ) {
				$parts[ '$' . $n ] = $match[ $n ] ?? '';
			}
			return array( 'frame' => preg_replace( '~[?&]h=$~', '', strtr( $site[1], $parts ) ), 'shape' => $site[2] ?? '16/9' );
		}
	}
	return array();
}

/**
 * Player of a video in another site.
 *
 * @param string $url Address of the page of the video.
 * @return array{frame?: string, shape?: string, html?: string, file?: string, image?: string} Empty if it cannot be found.
 */
function pknife_video_find( $url ) {
	$known = pknife_video_known( $url );
	if ( $known ) {
		return $known;
	}

	// For the rest, it is asked once and remembered.
	$key   = 'pknife_video_' . md5( $url );
	$found = get_transient( $key );
	if ( ! is_array( $found ) ) {
		$html  = wp_oembed_get( $url, array( 'discover' => false ) );
		$found = $html ? array( 'html' => $html ) : pknife_video_read( $url );
		set_transient( $key, $found, $found ? WEEK_IN_SECONDS : HOUR_IN_SECONDS );
	}
	return $found;
}

/**
 * Player that a page declares for its own video, in the data meant for search
 * engines and social networks.
 *
 * @param string $url Address of the page.
 * @return array
 */
function pknife_video_read( $url ) {
	$answer = wp_safe_remote_get( $url, array( 'timeout' => 8, 'limit_response_size' => 3 * MB_IN_BYTES, 'user-agent' => 'PocketKnife/' . PKNIFE_VERSION . ' (link preview)' ) );
	$page   = 200 === wp_remote_retrieve_response_code( $answer ) ? wp_remote_retrieve_body( $answer ) : '';
	if ( '' === $page ) {
		return array();
	}
	$video = null;
	preg_match_all( '~<script[^>]+application/ld\+json[^>]*>(.*?)</script>~is', $page, $blocks );
	foreach ( $blocks[1] as $block ) {
		$data = json_decode( trim( $block ), true );
		if ( is_array( $data ) ) {
			$video = pknife_video_object( $data );
			if ( $video ) {
				break;
			}
		}
	}
	$meta = array();
	preg_match_all( '~<meta\b[^>]*>~i', $page, $tags );
	foreach ( $tags[0] as $tag ) {
		if ( preg_match( '~(?:property|name)\s*=\s*["\']((?:og|twitter):[\w:]+)["\']~i', $tag, $name ) && preg_match( '~content\s*=\s*(["\'])(.*?)\1~is', $tag, $content ) ) {
			$meta[ strtolower( $name[1] ) ] ??= html_entity_decode( $content[2], ENT_QUOTES, 'UTF-8' );
		}
	}
	$image  = $video['thumbnailUrl'] ?? $meta['og:image'] ?? '';
	$image  = is_array( $image ) ? (string) reset( $image ) : (string) $image;
	$shared = $meta['og:video:secure_url'] ?? $meta['og:video:url'] ?? $meta['og:video'] ?? '';
	$file   = '~\.(?:mp4|m4v|webm)(?:[?#]|$)~i';
	foreach ( array( $video['embedUrl'] ?? '', $meta['twitter:player'] ?? '', preg_match( $file, $shared ) ? '' : $shared ) as $frame ) {
		if ( is_string( $frame ) && 'https' === wp_parse_url( $frame, PHP_URL_SCHEME ) ) {
			return array( 'frame' => $frame, 'found' => 1, 'shape' => '16/9' );
		}
	}
	foreach ( array( $video['contentUrl'] ?? '', $shared ) as $source ) {
		if ( is_string( $source ) && 'https' === wp_parse_url( $source, PHP_URL_SCHEME ) && preg_match( '~\.(?:mp4|m4v|webm|m3u8)(?:[?#]|$)~i', $source ) ) {
			return array( 'file' => $source, 'image' => $image );
		}
	}
	return pknife_video_inside( $page, $url );
}

/**
 * First video of a known site inside an article, such as a piece of news: one
 * that it shows or, if there is none, a page of a video in its own site.
 *
 * @param string $page HTML.
 * @param string $url  Address of the page.
 * @return array
 */
function pknife_video_inside( $page, $url ) {
	// Menus and recommendations are left out.
	$page = preg_match( '~<article\b.*</article>~is', $page, $match ) || preg_match( '~<main\b.*</main>~is', $page, $match ) ? $match[0] : '';
	$host = preg_replace( '~^www\.~', '', (string) wp_parse_url( $url, PHP_URL_HOST ) );
	foreach ( array( '~<iframe\b[^>]*?\s(?:data-)?src\s*=\s*["\']([^"\']+)~i', '~<a\b[^>]*?\shref\s*=\s*["\']([^"\']+)~i' ) as $n => $pattern ) {
		preg_match_all( $pattern, $page, $found );
		foreach ( $found[1] as $address ) {
			$address = WP_Http::make_absolute_url( html_entity_decode( $address, ENT_QUOTES, 'UTF-8' ), $url );
			if ( 0 === $n || preg_replace( '~^www\.~', '', (string) wp_parse_url( $address, PHP_URL_HOST ) ) === $host ) {
				$known = pknife_video_known( $address );
				if ( $known ) {
					return $known;
				}
			}
		}
	}
	return array();
}

/**
 * First video in the structured data of a page.
 *
 * @param array $data Decoded data.
 * @return array|null
 */
function pknife_video_object( $data ) {
	if ( in_array( 'VideoObject', (array) ( $data['@type'] ?? array() ), true ) && ( ! empty( $data['embedUrl'] ) || ! empty( $data['contentUrl'] ) ) ) {
		return $data;
	}
	foreach ( $data as $value ) {
		$video = is_array( $value ) ? pknife_video_object( $value ) : null;
		if ( $video ) {
			return $video;
		}
	}
	return null;
}

/**
 * Prints a video.
 *
 * @param array|string $atts Shortcode attributes.
 */
function pknife_video( $atts ) {
	$atts = shortcode_atts(
		array(
			'url'      => '',
			'webm'     => '',
			'ogv'      => '',
			'poster'   => '',
			'width'    => '',
			'shape'    => '',
			'controls' => 'true',
			'autoplay' => 'false',
			'loop'     => 'false',
			'muted'    => '',
			'preload'  => pknife_get( 'video', 'preload' ),
			'caption'  => '',
			'class'    => '',
		),
		$atts,
		'pocket_video'
	);
	$yes     = fn( $value ) => in_array( strtolower( (string) $value ), array( 'true', 'yes', '1' ), true );
	$width   = absint( $atts['width'] );
	$shape   = preg_match( '~^\d{1,2}/\d{1,2}$~', $atts['shape'] ) ? $atts['shape'] : '';
	$figure  = fn( $html ) => '' === $atts['caption'] ? $html : '<figure class="pknife-video-figure">' . $html . '<figcaption class="wp-caption-text">' . wp_kses_post( $atts['caption'] ) . '</figcaption></figure>';
	$address = esc_url_raw( wp_specialchars_decode( $atts['url'] ), array( 'http', 'https' ) );

	// The page of a video, and not a file.
	if ( $address && ! preg_match( '~\.(?:mp4|m4v|webm|ogv|mov|m3u8)$~i', (string) wp_parse_url( $address, PHP_URL_PATH ) ) ) {
		$found = pknife_video_find( $address );
		if ( isset( $found['frame'] ) ) {
			$shape = $shape ?: $found['shape'];
			// Vertical videos are not as wide as the text.
			$limit = $width ?: ( '9/16' === $shape ? 360 : 0 );
			$title = '' !== $atts['caption'] ? wp_strip_all_tags( $atts['caption'] ) : sprintf( /* translators: %s: address of a site. */ __( 'Video from %s', 'pocket-knife' ), preg_replace( '~^www\.~', '', (string) wp_parse_url( $address, PHP_URL_HOST ) ) );
			return $figure(
				'<iframe class="' . esc_attr( trim( 'pknife-video pknife-video-frame ' . $atts['class'] ) ) . '" src="' . esc_url( $found['frame'] ) . '" title="' . esc_attr( $title ) . '" loading="lazy" allowfullscreen allow="fullscreen; picture-in-picture; encrypted-media" referrerpolicy="strict-origin-when-cross-origin"'
				// A player found in a page that is not on the list cannot take the reader elsewhere.
				. ( isset( $found['found'] ) ? ' sandbox="allow-scripts allow-same-origin allow-popups allow-presentation"' : '' )
				. ' style="--pknife-shape:' . $shape . ( $limit ? ";--pknife-width:{$limit}px" : '' ) . '"></iframe>'
			);
		}
		if ( isset( $found['html'] ) ) {
			return $figure( '<div class="pknife-video-embed">' . $found['html'] . '</div>' );
		}
		if ( ! isset( $found['file'] ) ) {
			return '<p><a href="' . esc_url( $address ) . '">' . esc_html( '' !== $atts['caption'] ? wp_strip_all_tags( $atts['caption'] ) : $address ) . '</a></p>'
				. ( current_user_can( 'edit_posts' ) ? '<p>' . esc_html__( 'That page does not offer its video to other sites, so only a link is shown. Only you see this notice.', 'pocket-knife' ) . '</p>' : '' );
		}
		$atts['url']    = $found['file'];
		$atts['poster'] = $atts['poster'] ?: $found['image'];
	}

	$sources = '';
	foreach ( array( 'webm', 'url', 'ogv' ) as $field ) {
		$url = esc_url( $atts[ $field ] );
		if ( $url ) {
			$path     = (string) wp_parse_url( $atts[ $field ], PHP_URL_PATH );
			$type     = array(
				'm3u8' => 'application/vnd.apple.mpegurl',
				'webm' => 'video/webm',
				'ogv'  => 'video/ogg',
				'mp4'  => 'video/mp4',
				'm4v'  => 'video/mp4',
			)[ strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ] ?? '';
			$sources .= '<source src="' . $url . '"' . ( $type ? ' type="' . $type . '"' : '' ) . '>';
		}
	}
	if ( '' === $sources ) {
		return current_user_can( 'edit_posts' ) ? '<p>' . esc_html__( 'This video has no address.', 'pocket-knife' ) . '</p>' : '';
	}
	$autoplay = $yes( $atts['autoplay'] );
	// Browsers only start a video by themselves if it has no sound.
	$muted   = '' === $atts['muted'] ? $autoplay : $yes( $atts['muted'] );
	$preload = in_array( $atts['preload'], array( 'none', 'metadata', 'auto' ), true ) ? $atts['preload'] : 'metadata';
	$html    = '<video class="' . esc_attr( trim( 'pknife-video ' . $atts['class'] ) ) . '" playsinline preload="' . $preload . '"'
		. ( $yes( $atts['controls'] ) ? ' controls' : '' )
		. ( $autoplay ? ' autoplay' : '' )
		. ( $yes( $atts['loop'] ) ? ' loop' : '' )
		. ( $muted ? ' muted' : '' )
		. ( pknife_get( 'video', 'download' ) ? '' : ' controlslist="nodownload"' )
		. ( $atts['poster'] ? ' poster="' . esc_url( $atts['poster'] ) . '"' : '' )
		. ( $width ? " style=\"--pknife-width:{$width}px\"" : '' ) . '>' . $sources . '</video>';
	return $figure( $html );
}
