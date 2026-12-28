/* Delete confirmation and live preview. */
( function () {
    'use strict';

    document.querySelectorAll( '[data-confirm]' ).forEach( ( button ) => {
        button.addEventListener( 'click', ( event ) => {
            if ( ! window.confirm( button.dataset.confirm ) ) {
                event.preventDefault();
            }
        } );
    } );

    const form = document.getElementById( 'buddytabs-form' );
    if ( ! form ) {
        return;
    }
    const preview = form.querySelector( '.buddytabs-preview' );
    const list = preview.querySelector( 'ul' );
    const own = list.querySelector( '.is-own' );
    const places = JSON.parse( preview.dataset.places );
    const others = [ ...list.children ].filter( ( item ) => item !== own ).sort( ( a, b ) => a.dataset.position - b.dataset.position );

    function value( name ) {
        const field = form.elements[ 'tab[' + name + ']' ];
        return field ? field.value : '';
    }

    function update() {
        const page = document.getElementById( 'buddytabs-page' );
        const title = value( 'source' ) === 'page' && page && page.value !== '0' ? page.selectedOptions[ 0 ].text.trim() : '';
        const field = document.getElementById( 'buddytabs-name' );
        field.placeholder = title || 'My Tab';
        own.textContent = field.value.trim() || field.placeholder;
        own.classList.toggle( 'is-off', ! form.elements[ 'tab[enabled]' ].checked );
        list.append( ...others );
        list.insertBefore( own, others.find( ( item ) => Number( item.dataset.position ) > places[ value( 'place' ) ] ) || null );

        preview.querySelectorAll( '[data-mode]' ).forEach( ( part ) => {
            part.hidden = part.dataset.mode !== value( 'mode' );
        } );
        form.querySelectorAll( '[data-buddytabs-when]' ).forEach( ( part ) => {
            const [ name, wanted ] = part.dataset.buddytabsWhen.split( '=' );
            part.hidden = value( name ) !== wanted;
        } );
    }

    form.addEventListener( 'input', update );
    update();
} )();
