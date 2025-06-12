<?php
/**	
 * Javascript functionality for adding of keys.
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type='text/javascript'><?php endif

?>
    var name_changed = $("#name").val() != "";

    $("#name").live('change', function (){
        name_changed = $(this).val() != "";
    });

    $("#town_id").change(function() {

        if (!name_changed)
            $("#name").val($("#address_point_name").val());
    });