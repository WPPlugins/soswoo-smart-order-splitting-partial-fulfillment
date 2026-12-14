( function ( $ ) {
	'use strict';

	/**
	 * Clamp split quantity inputs between 0 and their declared max attribute,
	 * highlight active selections, and toggle submit button state.
	 */
	function syncSplitControls( $metabox ) {
		var $inputs    = $metabox.find( '.soswoo-sos-split-qty' );
		var $submitBtn = $metabox.find( 'button[name="soswoo_sos_do_split"]' );
		var hasValid   = false;

		$inputs.each( function () {
			var $input = $( this );
			var rawVal = parseFloat( $input.val() );
			var maxVal = parseFloat( $input.attr( 'max' ) );

			if ( isNaN( rawVal ) || rawVal <= 0 ) {
				$input.removeClass( 'soswoo-sos-split-qty--selected' );
				return;
			}

			if ( ! isNaN( maxVal ) && rawVal > maxVal ) {
				rawVal = maxVal;
				$input.val( maxVal );
			}

			$input.addClass( 'soswoo-sos-split-qty--selected' );
			hasValid = true;
		} );

		if ( $submitBtn.length ) {
			$submitBtn.prop( 'disabled', ! hasValid );
		}
	}

	$( function () {
		var $metabox = $( '#soswoo_sos_order_split' );
		if ( ! $metabox.length ) {
			return;
		}

		syncSplitControls( $metabox );

		$metabox.on( 'input change', '.soswoo-sos-split-qty', function () {
			syncSplitControls( $metabox );
		} );
	} );
} )( jQuery );