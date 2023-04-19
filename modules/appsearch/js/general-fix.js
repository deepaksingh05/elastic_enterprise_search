/**
 * @file
 * JavaScript file for the fixing accordion.
 */

 ( function( $, Drupal, drupalSettings ) {
    Drupal.behaviors.appsearch = {
      attach: function attach( context, settings ) {
        $(document).ready(function() {
          $(document).on('click','.sui-layout-sidebar fieldset legend',function() {
            $(this).next('.sui-multi-checkbox-facet').slideToggle(100);
            $(this).parent().toggleClass('show');
          });
        });
      }
    };
  } )( jQuery, Drupal, drupalSettings );
