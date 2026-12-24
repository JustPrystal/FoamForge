<?php

	function enqueue_stuff() {

		$templatedir = get_template_directory_uri();
		$enqueList = [	
			[
				"name" => 'slick-theme.min.css', 
				"type" => 'css',
				"path" => 'https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.8.1/slick-theme.min.css',
				"version" => '1.8.1'
			],
			[
				"name" => 'slick.min.css', 
				"type" => 'css',
				"path" => 'https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.8.1/slick.min.css',
				"version" => '1.8.1'
			],
			[
				"name" => 'select-2.css', 
				"type" => 'css',
				"path" => 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css',
				"version" => '4.1.0'
			],
			[
				"name" => 'style.css', 
				"type" => 'css',
				"path" => $templatedir . '/style.css',
				"version" => filemtime(get_theme_file_path('/style.css'))
			],
			[
				"name" => 'select-2.js', 
				"type" => 'js',
				"path" => 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
				"version" => '4.1.0',
				"loadInFooter" => false
			],
			[
				"name" => 'slick.js', 
				"type" => 'js',
				"path" => 'https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.8.1/slick.min.js',
				"version" => '1.8.1',
				"loadInFooter" => false
			],
			[
				"name" => 'products-slider.js', 
				"type" => 'js',
				"path" => $templatedir . '/assets/js/product-slider.js',
				"version" => '1.0.0',
				"loadInFooter" => false
			],
			[
				"name" => 'products.js', 
				"type" => 'js',
				"path" => $templatedir . '/assets/js/products.js',
				"version" => '1.0.1',
				"loadInFooter" => true
			],
		];
		
		// The theme's scripts use $. Share WordPress's jQuery instead of loading a second copy,
		// which wipes out the add-ons WooCommerce's checkout script needs.
		wp_add_inline_script( 'jquery-core', 'window.$ = window.jQuery;' );

		foreach($enqueList as $asset) {	
			if ($asset['type'] === 'css') {
				wp_enqueue_style( 
					'ff_'.$asset['name'],  	// handle
					$asset['path'], 			// src
					null, 						// deps
					$asset['version'] 			// ver
				);	
			}	
			if ($asset['type'] === 'js') {
				wp_enqueue_script( 
					'ff_'.$asset['name'],  	// handle
					$asset['path'], 			// src
					array( 'jquery' ), 			// deps
					$asset['version'], 			// ver
					$asset['loadInFooter']		// in footer
				);	
			}
		}
	} 
	
	add_action( 'wp_enqueue_scripts', 'enqueue_stuff' );
	
	
	// Function to defer or asynchronously load scripts for SEO Performance
	
	// Checks the script's handle only: the tag also holds inline data, which can contain the word "defer"
	function js_async_attr($tag, $handle){	
		if (false !== strpos($handle, 'defer') ) {
			 return str_replace( ' src', '  defer="defer" src', $tag ); 
		}
		return $tag;
	}
	add_filter( 'script_loader_tag', 'js_async_attr', 1, 2 );
	

?>
