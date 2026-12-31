/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

/* global describe, it, expect, jest */
import {
	checkFile,
	createMediaUpload,
	toBlockMedia,
	withTitle,
} from '../media';

const MB = 1024 * 1024;

const OPTIONS = {
	uploadUrl: '/blockberg/upload',
	maxUploadSize: null,
	allowedMimeTypes: null,
};

const createFile = ( name, type, size = null ) => {
	const file = new window.File( [ 'x' ], name, { type } );
	if ( size !== null ) {
		Object.defineProperty( file, 'size', { value: size } );
	}
	return file;
};

const RESPONSE = {
	id: '7',
	url: 'https://example.test/a.png',
	alt: 'An image',
	width: 1200,
	height: 800,
	mime: 'image/png',
};

describe( 'toBlockMedia', () => {
	it( 'maps the full contract', () => {
		expect( toBlockMedia( RESPONSE ) ).toEqual( {
			id: 7,
			url: 'https://example.test/a.png',
			alt: 'An image',
			width: 1200,
			height: 800,
			mime: 'image/png',
			type: 'image',
		} );
	} );

	it.each( [
		[ 'null', null ],
		[ 'a missing url', { id: '1' } ],
		[ 'an empty url', { id: '1', url: '' } ],
		[ 'a non-string url', { id: '1', url: 5 } ],
	] )( 'throws for %s', ( name, item ) => {
		expect( () => toBlockMedia( item ) ).toThrow( Error );
	} );

	it( 'turns a non-string alt into an empty string', () => {
		expect( toBlockMedia( { ...RESPONSE, alt: 5 } ).alt ).toBe( '' );
		expect( toBlockMedia( { ...RESPONSE, alt: undefined } ).alt ).toBe(
			''
		);
	} );

	it.each( [ [ '12.5' ], [ 'wide' ], [ 1.5 ], [ null ], [ undefined ] ] )(
		'turns the non-integer size %p into undefined',
		( value ) => {
			const media = toBlockMedia( {
				...RESPONSE,
				width: value,
				height: value,
			} );

			expect( media.width ).toBeUndefined();
			expect( media.height ).toBeUndefined();
		}
	);

	it.each( [ [ null ], [ undefined ] ] )(
		'turns an id of %p into undefined',
		( id ) => {
			expect( toBlockMedia( { ...RESPONSE, id } ).id ).toBeUndefined();
		}
	);

	it.each( [
		[ 'a digit string', '7', 7 ],
		[ 'a digit string of 0', '0', 0 ],
		[ 'a numeric id', 12, 12 ],
		[ 'a numeric id of 0', 0, 0 ],
	] )( 'passes on %s as the number %p', ( name, id, expected ) => {
		expect( toBlockMedia( { ...RESPONSE, id } ).id ).toBe( expected );
	} );

	it.each( [
		[ 'a storage path', 'blockberg/2026/11/abc.png' ],
		[ 'digits followed by a letter', '7a' ],
		[ 'a decimal string', '1.5' ],
		[ 'a negative digit string', '-1' ],
		[ 'a negative number', -1 ],
		[ 'a fractional number', 1.5 ],
		[ 'a 20-digit string', '12345678901234567890' ],
		[ 'a number above the safe integer range', 2 ** 60 ],
		[ 'an empty string', '' ],
	] )( 'turns %s into an undefined id', ( name, id ) => {
		expect( toBlockMedia( { ...RESPONSE, id } ).id ).toBeUndefined();
	} );

	it( 'keeps url, alt, mime and type when the id is a storage path', () => {
		expect(
			toBlockMedia( { ...RESPONSE, id: 'blockberg/2026/11/abc.png' } )
		).toEqual( {
			id: undefined,
			url: 'https://example.test/a.png',
			alt: 'An image',
			width: 1200,
			height: 800,
			mime: 'image/png',
			type: 'image',
		} );
	} );

	it( 'gives an empty mime and no type when the mime is missing', () => {
		const media = toBlockMedia( { ...RESPONSE, mime: undefined } );

		expect( media.mime ).toBe( '' );
		expect( media.type ).toBeUndefined();
	} );
} );

describe( 'checkFile', () => {
	it( 'names the file and the limit when the file is too large', () => {
		const message = checkFile(
			createFile( 'big.png', 'image/png', 5 * MB + 1 ),
			{ ...OPTIONS, maxUploadSize: 5 * MB }
		);

		expect( message ).toBe(
			'big.png is larger than the maximum upload size of 5 MB. Choose a smaller file.'
		);
	} );

	it( 'passes a file exactly at the limit', () => {
		expect(
			checkFile( createFile( 'ok.png', 'image/png', 5 * MB ), {
				...OPTIONS,
				maxUploadSize: 5 * MB,
			} )
		).toBeNull();
	} );

	it( 'reports sizes below 1 MB in KB', () => {
		const message = checkFile( createFile( 'a.png', 'image/png', 2049 ), {
			...OPTIONS,
			maxUploadSize: 2048,
		} );

		expect( message ).toContain( '2 KB' );
	} );

	it( 'does not check the size without maxUploadSize', () => {
		expect(
			checkFile(
				createFile( 'huge.png', 'image/png', 9999 * MB ),
				OPTIONS
			)
		).toBeNull();
	} );

	it( 'rejects a type missing from allowedMimeTypes', () => {
		const message = checkFile( createFile( 'a.gif', 'image/gif' ), {
			...OPTIONS,
			allowedMimeTypes: [ 'image/png', 'image/jpeg' ],
		} );

		expect( message ).toContain( 'a.gif' );
	} );

	it( 'lists the allowed types in the type message', () => {
		const message = checkFile( createFile( 'a.gif', 'image/gif' ), {
			...OPTIONS,
			allowedMimeTypes: [ 'image/png', 'image/jpeg' ],
		} );

		expect( message ).toBe(
			'a.gif: this file type is not allowed. Allowed types: image/png, image/jpeg.'
		);
	} );

	it( 'accepts a type listed in allowedMimeTypes', () => {
		expect(
			checkFile( createFile( 'a.png', 'image/png' ), {
				...OPTIONS,
				allowedMimeTypes: [ 'image/png' ],
			} )
		).toBeNull();
	} );

	it( 'accepts image/png for allowedTypes image', () => {
		expect(
			checkFile( createFile( 'a.png', 'image/png' ), OPTIONS, [
				'image',
			] )
		).toBeNull();
	} );

	it( 'rejects application/pdf for allowedTypes image', () => {
		const message = checkFile(
			createFile( 'a.pdf', 'application/pdf' ),
			OPTIONS,
			[ 'image' ]
		);

		expect( message ).toBe(
			'a.pdf: this block does not accept this file type. Choose another file.'
		);
	} );

	it( 'matches a full mime type in allowedTypes exactly', () => {
		expect(
			checkFile( createFile( 'a.png', 'image/png' ), OPTIONS, [
				'image/png',
			] )
		).toBeNull();
		expect(
			checkFile( createFile( 'a.jpg', 'image/jpeg' ), OPTIONS, [
				'image/png',
			] )
		).not.toBeNull();
	} );

	it( 'does not treat a type prefix without a slash as a match', () => {
		expect(
			checkFile( createFile( 'a.x', 'imagery/x' ), OPTIONS, [ 'image' ] )
		).not.toBeNull();
	} );

	it.each( [ [ null ], [ [] ] ] )(
		'does not check the type for allowedTypes %p',
		( allowedTypes ) => {
			expect(
				checkFile(
					createFile( 'a.pdf', 'application/pdf' ),
					OPTIONS,
					allowedTypes
				)
			).toBeNull();
		}
	);
} );

describe( 'createMediaUpload', () => {
	const setup = ( options = OPTIONS ) => {
		const api = { request: jest.fn() };
		const onNotice = jest.fn();
		const mediaUpload = createMediaUpload( { api, options, onNotice } );
		return { api, onNotice, mediaUpload };
	};

	it( 'returns undefined without an uploadUrl', () => {
		expect(
			setup( { ...OPTIONS, uploadUrl: null } ).mediaUpload
		).toBeUndefined();
	} );

	it( 'returns a function with an uploadUrl', () => {
		expect( typeof setup().mediaUpload ).toBe( 'function' );
	} );

	it( 'posts the file as form data in the file field to the uploadUrl', async () => {
		const { api, mediaUpload } = setup();
		api.request.mockResolvedValue( RESPONSE );
		const file = createFile( 'a.png', 'image/png' );

		await mediaUpload( {
			filesList: [ file ],
			onFileChange: jest.fn(),
		} );

		expect( api.request ).toHaveBeenCalledTimes( 1 );
		const [ url, init ] = api.request.mock.calls[ 0 ];
		expect( url ).toBe( '/blockberg/upload' );
		expect( init.method ).toBe( 'POST' );
		expect( init.body ).toBeInstanceOf( window.FormData );
		expect( init.body.get( 'file' ).name ).toBe( 'a.png' );
	} );

	it( 'accepts a FileList-like object', async () => {
		const { api, mediaUpload } = setup();
		api.request.mockResolvedValue( RESPONSE );
		const onFileChange = jest.fn();

		await mediaUpload( {
			filesList: { 0: createFile( 'a.png', 'image/png' ), length: 1 },
			onFileChange,
		} );

		expect( onFileChange ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'calls onFileChange with the accumulated list after each success', async () => {
		const { api, mediaUpload } = setup();
		const second = {
			...RESPONSE,
			id: '8',
			url: 'https://example.test/b.png',
		};
		api.request
			.mockResolvedValueOnce( RESPONSE )
			.mockResolvedValueOnce( second );
		const onFileChange = jest.fn();

		await mediaUpload( {
			filesList: [
				createFile( 'a.png', 'image/png' ),
				createFile( 'b.png', 'image/png' ),
			],
			onFileChange,
		} );

		expect( onFileChange ).toHaveBeenCalledTimes( 2 );
		expect( onFileChange.mock.calls[ 0 ][ 0 ] ).toEqual( [
			toBlockMedia( RESPONSE ),
		] );
		expect( onFileChange.mock.calls[ 1 ][ 0 ] ).toEqual( [
			toBlockMedia( RESPONSE ),
			toBlockMedia( second ),
		] );
		expect(
			onFileChange.mock.calls[ 1 ][ 0 ].map( ( media ) => media.id )
		).toEqual( [ 7, 8 ] );
	} );

	it( 'skips a file that fails the check and reports it', async () => {
		const { api, onNotice, mediaUpload } = setup( {
			...OPTIONS,
			maxUploadSize: 10,
		} );
		const onError = jest.fn();
		const onFileChange = jest.fn();

		await mediaUpload( {
			filesList: [ createFile( 'big.png', 'image/png', 11 ) ],
			onFileChange,
			onError,
		} );

		expect( api.request ).not.toHaveBeenCalled();
		expect( onFileChange ).not.toHaveBeenCalled();
		expect( onNotice ).toHaveBeenCalledTimes( 1 );
		expect( onNotice.mock.calls[ 0 ][ 0 ] ).toContain( 'big.png' );
		expect( onError ).toHaveBeenCalledWith( onNotice.mock.calls[ 0 ][ 0 ] );
	} );

	it( 'applies the allowedTypes of the block', async () => {
		const { api, onNotice, mediaUpload } = setup();

		await mediaUpload( {
			filesList: [ createFile( 'a.pdf', 'application/pdf' ) ],
			onFileChange: jest.fn(),
			allowedTypes: [ 'image' ],
		} );

		expect( api.request ).not.toHaveBeenCalled();
		expect( onNotice ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'reports a failed request and still uploads the other files', async () => {
		const { api, onNotice, mediaUpload } = setup();
		api.request
			.mockRejectedValueOnce( new Error( 'Server exploded' ) )
			.mockResolvedValueOnce( RESPONSE );
		const onError = jest.fn();
		const onFileChange = jest.fn();

		await mediaUpload( {
			filesList: [
				createFile( 'a.png', 'image/png' ),
				createFile( 'b.png', 'image/png' ),
			],
			onFileChange,
			onError,
		} );

		const message = 'Upload of a.png failed: Server exploded';
		expect( onNotice ).toHaveBeenCalledWith( message );
		expect( onError ).toHaveBeenCalledWith( message );
		expect( api.request ).toHaveBeenCalledTimes( 2 );
		expect( onFileChange ).toHaveBeenCalledTimes( 1 );
		expect( onFileChange ).toHaveBeenCalledWith( [
			toBlockMedia( RESPONSE ),
		] );
	} );

	it( 'reports a response that breaks the contract', async () => {
		const { api, onNotice, mediaUpload } = setup();
		api.request.mockResolvedValue( {} );
		const onFileChange = jest.fn();

		await mediaUpload( {
			filesList: [ createFile( 'a.png', 'image/png' ) ],
			onFileChange,
		} );

		expect( onFileChange ).not.toHaveBeenCalled();
		expect( onNotice.mock.calls[ 0 ][ 0 ] ).toContain(
			'Upload of a.png failed'
		);
	} );

	it( 'works when onError is undefined', async () => {
		const { api, onNotice, mediaUpload } = setup();
		api.request.mockRejectedValue( new Error( 'nope' ) );

		await expect(
			mediaUpload( {
				filesList: [ createFile( 'a.png', 'image/png' ) ],
				onFileChange: jest.fn(),
			} )
		).resolves.toBeUndefined();
		expect( onNotice ).toHaveBeenCalledTimes( 1 );
	} );
} );

describe( 'createMediaUpload onBusy', () => {
	const setup = ( options = OPTIONS ) => {
		const api = { request: jest.fn() };
		const onBusy = jest.fn();
		const mediaUpload = createMediaUpload( {
			api,
			options,
			onNotice: jest.fn(),
			onBusy,
		} );
		return { api, onBusy, mediaUpload };
	};

	it( 'reports +1 before the request and -1 after a success', async () => {
		const { api, onBusy, mediaUpload } = setup();
		const calls = [];
		onBusy.mockImplementation( ( change ) => calls.push( change ) );
		api.request.mockImplementation( () => {
			calls.push( 'request' );
			return Promise.resolve( RESPONSE );
		} );

		await mediaUpload( {
			filesList: [ createFile( 'a.png', 'image/png' ) ],
			onFileChange: jest.fn(),
		} );

		expect( calls ).toEqual( [ 1, 'request', -1 ] );
	} );

	it( 'reports -1 after a failed request', async () => {
		const { api, onBusy, mediaUpload } = setup();
		api.request.mockRejectedValue( new Error( 'boom' ) );

		await mediaUpload( {
			filesList: [ createFile( 'a.png', 'image/png' ) ],
			onFileChange: jest.fn(),
		} );

		expect( onBusy.mock.calls ).toEqual( [ [ 1 ], [ -1 ] ] );
	} );

	it( 'reports -1 when the response is not valid media', async () => {
		const { api, onBusy, mediaUpload } = setup();
		api.request.mockResolvedValue( {} );

		await mediaUpload( {
			filesList: [ createFile( 'a.png', 'image/png' ) ],
			onFileChange: jest.fn(),
		} );

		expect( onBusy.mock.calls ).toEqual( [ [ 1 ], [ -1 ] ] );
	} );

	it( 'reports a pair for each file', async () => {
		const { api, onBusy, mediaUpload } = setup();
		api.request
			.mockResolvedValueOnce( RESPONSE )
			.mockRejectedValueOnce( new Error( 'boom' ) );

		await mediaUpload( {
			filesList: [
				createFile( 'a.png', 'image/png' ),
				createFile( 'b.png', 'image/png' ),
			],
			onFileChange: jest.fn(),
		} );

		expect( onBusy.mock.calls ).toEqual( [ [ 1 ], [ -1 ], [ 1 ], [ -1 ] ] );
	} );

	it( 'is not called for a file rejected before the request', async () => {
		const { api, onBusy, mediaUpload } = setup( {
			...OPTIONS,
			maxUploadSize: 10,
		} );

		await mediaUpload( {
			filesList: [ createFile( 'big.png', 'image/png', 11 ) ],
			onFileChange: jest.fn(),
		} );

		expect( api.request ).not.toHaveBeenCalled();
		expect( onBusy ).not.toHaveBeenCalled();
	} );

	it( 'works without onBusy', async () => {
		const api = { request: jest.fn().mockResolvedValue( RESPONSE ) };
		const onFileChange = jest.fn();
		const mediaUpload = createMediaUpload( {
			api,
			options: OPTIONS,
			onNotice: jest.fn(),
		} );

		await expect(
			mediaUpload( {
				filesList: [ createFile( 'a.png', 'image/png' ) ],
				onFileChange,
			} )
		).resolves.toBeUndefined();
		expect( onFileChange ).toHaveBeenCalledTimes( 1 );
	} );
} );

describe( 'withTitle', () => {
	it( 'gives a file that is no picture its name as title', () => {
		const media = toBlockMedia( {
			url: 'https://example.test/report.pdf',
			mime: 'application/pdf',
		} );

		expect( withTitle( media, 'report.pdf' ) ).toEqual( {
			...media,
			title: 'report.pdf',
		} );
	} );

	it.each( [
		[ 'a video', 'video/mp4' ],
		[ 'an audio file', 'audio/mpeg' ],
		[ 'a file of unknown type', '' ],
	] )( 'gives %s a title', ( name, mime ) => {
		const media = toBlockMedia( {
			url: 'https://example.test/x',
			mime,
		} );

		expect( withTitle( media, 'x.bin' ).title ).toBe( 'x.bin' );
	} );

	it( 'gives a picture none, and returns it as it is', () => {
		const media = toBlockMedia( {
			url: 'https://example.test/a.png',
			mime: 'image/png',
		} );

		expect( withTitle( media, 'a.png' ) ).toBe( media );
		expect( withTitle( media, 'a.png' ) ).not.toHaveProperty( 'title' );
	} );

	it( 'does not change the media object it is given', () => {
		const media = toBlockMedia( {
			url: 'https://example.test/r.pdf',
			mime: 'application/pdf',
		} );

		withTitle( media, 'r.pdf' );

		expect( media ).not.toHaveProperty( 'title' );
	} );
} );

describe( 'createMediaUpload titles', () => {
	const upload = async ( file, response ) => {
		const api = { request: jest.fn().mockResolvedValue( response ) };
		const onFileChange = jest.fn();
		const mediaUpload = createMediaUpload( {
			api,
			options: OPTIONS,
			onNotice: jest.fn(),
		} );

		await mediaUpload( { filesList: [ file ], onFileChange } );

		return onFileChange.mock.calls[ 0 ][ 0 ][ 0 ];
	};

	it( 'gives an uploaded file that is no picture the name it had on the disk', async () => {
		const media = await upload(
			createFile( 'Annual report.pdf', 'application/pdf' ),
			{
				id: '9',
				url: 'https://example.test/uploads/3f2a.pdf',
				mime: 'application/pdf',
			}
		);

		expect( media.title ).toBe( 'Annual report.pdf' );
	} );

	it( 'gives an uploaded picture no title', async () => {
		const media = await upload(
			createFile( 'a.png', 'image/png' ),
			RESPONSE
		);

		expect( media ).not.toHaveProperty( 'title' );
	} );
} );
