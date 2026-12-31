<?php

/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

declare(strict_types=1);
$b = '<!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button">Go</a></div><!-- /wp:button -->';
$p = '<!-- wp:paragraph --><p>Text</p><!-- /wp:paragraph -->';
return [
 'buttons-default' => '<!-- wp:buttons --><div class="wp-block-buttons">'.$b.'</div><!-- /wp:buttons -->',
 'buttons-vertical-center' => '<!-- wp:buttons {"layout":{"type":"flex","orientation":"vertical","justifyContent":"center"}} --><div class="wp-block-buttons">'.$b.'</div><!-- /wp:buttons -->',
 'buttons-legacy-class' => '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"right"}} --><div class="wp-block-buttons is-content-justification-right">'.$b.'</div><!-- /wp:buttons -->',
 'buttons-gap-preset' => '<!-- wp:buttons {"style":{"spacing":{"blockGap":{"left":"var:preset|spacing|40"}}}} --><div class="wp-block-buttons">'.$b.'</div><!-- /wp:buttons -->',
 'group-flow' => '<!-- wp:group --><div class="wp-block-group">'.$p.'</div><!-- /wp:group -->',
 'group-constrained' => '<!-- wp:group {"layout":{"type":"constrained"}} --><div class="wp-block-group">'.$p.'</div><!-- /wp:group -->',
 'group-constrained-sizes' => '<!-- wp:group {"layout":{"type":"constrained","contentSize":"640px","wideSize":"1000px"}} --><div class="wp-block-group">'.$p.'</div><!-- /wp:group -->',
 'group-legacy-inherit' => '<!-- wp:group {"layout":{"inherit":true}} --><div class="wp-block-group">'.$p.'</div><!-- /wp:group -->',
 'group-row' => '<!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} --><div class="wp-block-group">'.$p.$p.'</div><!-- /wp:group -->',
 'group-stack' => '<!-- wp:group {"layout":{"type":"flex","orientation":"vertical"}} --><div class="wp-block-group">'.$p.'</div><!-- /wp:group -->',
 'group-flow-gap' => '<!-- wp:group {"style":{"spacing":{"blockGap":"2rem"}}} --><div class="wp-block-group">'.$p.$p.'</div><!-- /wp:group -->',
 'group-grid-count' => '<!-- wp:group {"layout":{"type":"grid","columnCount":3}} --><div class="wp-block-group">'.$p.'</div><!-- /wp:group -->',
 'group-grid-min' => '<!-- wp:group {"layout":{"type":"grid","minimumColumnWidth":"10rem"}} --><div class="wp-block-group">'.$p.'</div><!-- /wp:group -->',
 'group-grid-default' => '<!-- wp:group {"layout":{"type":"grid"}} --><div class="wp-block-group">'.$p.'</div><!-- /wp:group -->',
 'columns-default' => '<!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column">'.$p.'</div><!-- /wp:column --></div><!-- /wp:columns -->',
 'columns-gap' => '<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"1rem","left":"3rem"}}}} --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column">'.$p.'</div><!-- /wp:column --></div><!-- /wp:columns -->',
 'quote' => '<!-- wp:quote --><blockquote class="wp-block-quote">'.$p.'</blockquote><!-- /wp:quote -->',
 'gallery' => '<!-- wp:gallery {"linkTo":"none"} --><figure class="wp-block-gallery has-nested-images columns-default is-cropped"><!-- wp:image {"id":1} --><figure class="wp-block-image"><img src="https://example.com/a.jpg" alt="" class="wp-image-1"/></figure><!-- /wp:image --></figure><!-- /wp:gallery -->',
 'gallery-gap' => '<!-- wp:gallery {"linkTo":"none","style":{"spacing":{"blockGap":{"top":"1rem","left":"2rem"}}}} --><figure class="wp-block-gallery has-nested-images columns-default is-cropped"><!-- wp:image {"id":1} --><figure class="wp-block-image"><img src="https://example.com/a.jpg" alt="" class="wp-image-1"/></figure><!-- /wp:image --></figure><!-- /wp:gallery -->',
 'group-row-gap' => '<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|30"}},"layout":{"type":"flex"}} --><div class="wp-block-group">'.$p.'</div><!-- /wp:group -->',
 'columns-own-wrap' => '<!-- wp:columns {"layout":{"type":"flex","flexWrap":"nowrap"}} --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column">'.$p.'</div><!-- /wp:column --></div><!-- /wp:columns -->',
 'buttons-wrap-default' => '<!-- wp:buttons {"layout":{"type":"flex","flexWrap":"wrap"}} --><div class="wp-block-buttons">'.$b.'</div><!-- /wp:buttons -->',
 'group-grid-both' => '<!-- wp:group {"layout":{"type":"grid","columnCount":4,"minimumColumnWidth":"8rem"}} --><div class="wp-block-group">'.$p.'</div><!-- /wp:group -->',
];
