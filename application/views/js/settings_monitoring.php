<?php
/**
 * Settings monitoring javascript view.
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	$("#monitoring_notification").live("change", function()
  {
      var enabled = $(this).is(":checked");
      $("#monitoring_email_to, #monitoring_notification_interval, #monitoring_notification_down_host_interval, #monitoring_notification_up_host_interval, #monitoring_notification_minimum_down_host_time").parent().parent().toggle(enabled);
  });

  $("#monitoring_notification").trigger("change");
