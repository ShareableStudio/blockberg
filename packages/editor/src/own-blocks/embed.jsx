/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/**
 * core/embed with an editor of our own. The original asks a WordPress site for the player of an address; this one
 * builds it, for YouTube and Vimeo. What is saved is the original's, so content works the same in WordPress. The
 * page's player comes from PHP (core's Renderer\Block\Embed), which reads the same addresses.
 */
import metadata from '@wordpress/block-library/build-module/embed/block.json';
import deprecated from '@wordpress/block-library/build-module/embed/deprecated.mjs';
import save from '@wordpress/block-library/build-module/embed/save.mjs';
import {
	BlockControls,
	BlockIcon,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import { createBlock, registerBlockType } from '@wordpress/blocks';
import {
	Button,
	Path,
	Placeholder,
	SVG,
	TextControl,
	ToolbarButton,
	ToolbarGroup,
} from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, _x } from '@wordpress/i18n';

export const name = metadata.name;

const icon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path d="M4 5h16v14H4V5Zm1.5 1.5v11h13v-11h-13Zm4.5 2.25L15.25 12 10 15.25v-6.5Z" />
	</SVG>
);

/**
 * Where the video begins: "90", "90s" or "1h2m3s" in the address, seconds for
 * the player.
 *
 * @param {URLSearchParams} query
 * @return {string} What the address of the player ends with.
 */
function startOf( query ) {
	const match =
		/^(?=[0-9])(?:([0-9]{1,2})h)?(?:([0-9]{1,4})m)?(?:([0-9]{1,6})s?)?$/.exec(
			query.get( 't' ) ?? query.get( 'start' ) ?? ''
		);
	const [ hours, minutes, seconds ] = ( match ?? [] )
		.slice( 1 )
		.map( ( part ) => Number( part ?? 0 ) );
	const start = match ? hours * 3600 + minutes * 60 + seconds : 0;
	return start === 0 ? '' : `?start=${ start }`;
}

/**
 * @param {string} address
 * @return {{ provider: string, player: string }|null} Null when it is no video we know.
 */
export function videoFrom( address ) {
	let url;
	try {
		url = new URL( address.trim() );
	} catch {
		return null;
	}
	if ( ! [ 'http:', 'https:' ].includes( url.protocol ) ) {
		return null;
	}
	const host = url.hostname.replace( /^(www|m|music)\./, '' );

	let id = null;
	if ( host === 'youtu.be' ) {
		id = url.pathname.slice( 1 );
	} else if ( [ 'youtube.com', 'youtube-nocookie.com' ].includes( host ) ) {
		id =
			url.pathname === '/watch'
				? url.searchParams.get( 'v' )
				: url.pathname.replace( /^\/(embed|shorts|live)\//, '' );
	}
	// A playlist: the player takes its name from "list", and plays nothing
	// without it.
	if ( id === 'videoseries' ) {
		const list = url.searchParams.get( 'list' ) ?? '';
		return /^[A-Za-z0-9_-]{2,64}$/.test( list )
			? {
					provider: 'youtube',
					player: `https://www.youtube-nocookie.com/embed/videoseries?list=${ list }`,
				}
			: null;
	}
	if ( id !== null && /^[A-Za-z0-9_-]{6,20}\/?$/.test( id ) ) {
		return {
			provider: 'youtube',
			player: `https://www.youtube-nocookie.com/embed/${ id.replace(
				'/',
				''
			) }${ startOf( url.searchParams ) }`,
		};
	}

	if ( [ 'vimeo.com', 'player.vimeo.com' ].includes( host ) ) {
		const match = /^\/(?:video\/)?([0-9]+)(?:\/([0-9a-f]+))?\/?$/.exec(
			url.pathname
		);
		if ( match ) {
			const hash = match[ 2 ] ?? url.searchParams.get( 'h' ) ?? '';
			return {
				provider: 'vimeo',
				player: `https://player.vimeo.com/video/${ match[ 1 ] }?dnt=1${
					/^[0-9a-f]+$/.test( hash ) ? `&h=${ hash }` : ''
				}`,
			};
		}
	}
	return null;
}

/**
 * @param {string} address Address of a video we know.
 * @return {Object} The attributes WordPress saves for it.
 */
const attributesFor = ( address ) => ( {
	url: address.trim(),
	type: 'video',
	providerNameSlug: videoFrom( address ).provider,
	responsive: true,
	className: 'wp-embed-aspect-16-9 wp-has-aspect-ratio',
} );

function Edit( { attributes, setAttributes, isSelected } ) {
	const { url, caption } = attributes;
	const [ address, setAddress ] = useState( url ?? '' );
	const [ isEditing, setIsEditing ] = useState( ! url );
	const [ isRefused, setIsRefused ] = useState( false );
	const blockProps = useBlockProps( { className: 'wp-block-embed' } );

	if ( isEditing ) {
		const onSubmit = ( event ) => {
			event.preventDefault();
			// The editor is inside the form of the page, which must not be sent.
			event.stopPropagation();
			if ( videoFrom( address ) === null ) {
				setIsRefused( true );
				return;
			}
			setAttributes( attributesFor( address ) );
			setIsEditing( false );
		};
		return (
			<div { ...blockProps }>
				<Placeholder
					icon={ <BlockIcon icon={ icon } /> }
					label={ __( 'Video embed' ) }
					instructions={ __(
						'Paste the address of a video on YouTube or Vimeo.'
					) }
				>
					<TextControl
						label={ __( 'Video address' ) }
						hideLabelFromVision
						type="url"
						value={ address }
						placeholder="https://www.youtube.com/watch?v=…"
						help={
							isRefused
								? __(
										'This is not the address of a YouTube or Vimeo video.'
									)
								: undefined
						}
						onChange={ ( value ) => {
							setAddress( value );
							setIsRefused( false );
						} }
						onKeyDown={ ( event ) =>
							event.key === 'Enter' && onSubmit( event )
						}
					/>
					<Button variant="primary" onClick={ onSubmit }>
						{ __( 'Embed' ) }
					</Button>
				</Placeholder>
			</div>
		);
	}

	const video = videoFrom( url );
	return (
		<>
			<BlockControls>
				<ToolbarGroup>
					<ToolbarButton
						onClick={ () => {
							setAddress( url );
							setIsEditing( true );
						} }
					>
						{ __( 'Replace' ) }
					</ToolbarButton>
				</ToolbarGroup>
			</BlockControls>
			<figure { ...blockProps }>
				<div className="wp-block-embed__wrapper">
					{ video ? (
						<iframe
							src={ video.player }
							title={ url }
							loading="lazy"
							allowFullScreen
							referrerPolicy="strict-origin-when-cross-origin"
							// A click selects the block first, then reaches the player.
							style={
								isSelected
									? undefined
									: { pointerEvents: 'none' }
							}
						/>
					) : (
						<span>{ url }</span>
					) }
				</div>
				{ ( isSelected || ! RichText.isEmpty( caption ) ) && (
					<RichText
						tagName="figcaption"
						className="wp-element-caption"
						value={ caption }
						placeholder={ __( 'Add caption' ) }
						onChange={ ( value ) =>
							setAttributes( { caption: value } )
						}
					/>
				) }
			</figure>
		</>
	);
}

export function init() {
	registerBlockType( name, {
		...metadata,
		title: _x( 'Video embed', 'block title' ),
		description: __( 'Show a video from YouTube or Vimeo.' ),
		category: 'media',
		keywords: [ 'youtube', 'vimeo', __( 'video' ) ],
		icon,
		// Without an address: the preview in the inserter must not load a player.
		example: {},
		edit: Edit,
		save,
		deprecated,
		transforms: {
			from: [
				{
					// The address of a video, pasted on a line of its own.
					type: 'raw',
					isMatch: ( node ) =>
						node.nodeName === 'P' &&
						/^\s*https?:\/\/\S+\s*$/i.test( node.textContent ) &&
						videoFrom( node.textContent ) !== null,
					transform: ( node ) =>
						createBlock( name, attributesFor( node.textContent ) ),
				},
			],
		},
	} );
}
