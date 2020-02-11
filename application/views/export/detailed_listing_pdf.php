<!doctype html>
<html>
	<head>
		<title><?php echo __('Invoice') ?></title>
		<STYLE type="text/css">
					body { padding: 0px; }
					p { font-size: 10px; padding: 0; margin: 0}
					table { font-size:12px; width:100%; border-collapse:collapse; }
					table.full { height: 100%; }
					td { vertical-align:top; }
					table.main { border:1px solid black; height:25cm; min-height:25cm; }
					table.main td { padding:10px 25px 5px 25px; border:1px solid black; }
					table.main td.bold { border:3px solid black; }
					table.main td.nopad { padding:10px 0px 5px 0px; }
					table.main td.nopad2 { padding: 0px; }
					table.main td.noborder { border: 0px; }
					table.main td.contractor { border: 0px; height: 161px; }
					table.main td.bank { border: 2px solid black; border-right: 0px; border-bottom: 1px solid black; height: 70px; padding-top: 2px; padding-bottom: 2px; }
					table.main td.symbol { border: 0px; height: 81px; }
					table.main td.customer { border: 2px solid black; border-bottom: 1px solid black; height: 150px; }
					table.main td.foot { padding:10px 0px 70px 25px; }
					
					table.note { width:15cm; border: none; }
					table.note td { font-size: 10px; padding: 0px; border: none; }
					
					table.footer { width:17.96cm; border:none; }
					table.footer td { border:none; padding: 10px; }
					table.footer td.qrcode { padding: 0; text-align: center; }
					table.footer td.item { padding: 0 10px; text-align:right; }
					table td.header { padding-top: 10px; font-size: 20px;}
					table.footer td.last {  padding-right: 25px; }
					table.footer td.signature { padding: 10px; }
					
					table.items { width:17.96cm;  }
					table.items td { padding: 1px; padding-right: 10px;  }
					table.items tr.first { border-bottom: 1px solid black; text-align:left; }
					table.items tr.last { border-top: 1px solid black; padding: 5px 10px 4px 0px; }
					table tr.number { font-size: 25px; padding-bottom: 15px; padding-top: 15px; }
					table.items tr.header { font-size: 15px; border: 1px solid black; }
					table.items tr.totals { font-size: 15px; border: 1px solid black; border-top: 1px solid black; border:none; }
					table.items td.total_price_vat { padding-right: 10px; border-top: 1px solid black; border:none; }
					table.items td.datetime { width: 25%; border-bottom: 1px solid black; text-align:left; }
					table.items td.last { border-top: 1px solid black; padding: 5px 10px 2px 0px; }
					
					table td.period { font-size: 15px;}
					table.items td.quan { width:9%; padding-bottom:5px; }
					table.items td.unitp { width:10%; padding-bottom:5px }
					table.items td.disc { width:7%; padding-bottom:5px }
					table.items td.datetime { width: 18%; }
					table.items td.called-number { width: 16%; }
					table.items td.descrition { width: 28%; }
					table.items td.length { width: 12%; }
					table.items td.price {  }
  					table.items td.vat { width: 5.8%; }
					table.items td.price-vat { white-space: nowrap; }
					table.items td.total { width:25%; padding:0px 25px 5px 0px; }
					table.items td.right {  padding-right:25px; }
					table.items td.left {  padding-left:25px; text-align:left; }
					table.items td.lastright { border-top: 1px solid black; padding:5px 25px 2px 0px; }
					table.items td.lastleft { border-top: 1px solid black; padding:5px 0px 2px 25px; text-align:left; }
					table.items td.text {  padding:10px 25px 10px 25px; text-align:left; border-top: 1px solid black; }
					table.items td.recap {  width:40%; padding:0px 0px 0px 25px; text-align:left; }
					
					table.head { font-size:18px; border:none; }
					table.head td.right { text-align:right; }
					table.numbers {border: 1px solid black; }
		</STYLE>
	</head>
	<body>
		<div style="width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">
			<table>
				<tr>
					<td class="header">
						<b><?php echo __('Detailed listing of services') ?></b>
					</td>
				</tr>
				<tr >
					<td class="period">
						<?php echo __('Period from') . " "  . date("d.m.Y", strtotime($start_date)) . " " .
							__('until') . " " . date("d.m.Y", strtotime($end_date))?>
					</td>
				</tr>
				<tr >
					<td class="period">
						<?php echo __('Partner company') . ": " . $invoice->partner_company?>
					</td>
				</tr>
			</table>
			<br />
			<table class="items" >
				<?php foreach ($items as $item): ?>
				<tr class="number" style="padding-top: 10px">
					<td style="font-size: 14px; padding-top: 10px; padding-bottom: 10px"><?php echo __('Number') . ": " . $item['number']?></td>
				</tr>
				<tr class="first header">
					<td class="date"><?php echo __('Date') ?></td>
					<td class="called-number"><?php echo __('Called number')?></td>
					<td class="descrition"><?php echo __('Description') ?></td>
					<td class="length"><?php echo __('Length') ?></td>
					<td class="price"><?php echo __('Price') ?></td>
					<td class="vat"><?php echo __('VAT') ?></td>
					<td class="price-vat"><?php echo __('Price VAT') ?></td>
				</tr>
				<?php 
					$sms_count = 0; 
					$mms_count = 0;
				?>
				<?php foreach($item['calls'] as $call):?>
				<tr> 
					<?php 
						if($call->type == Phone_invoice_user_item_Model::TYPE_SMS_MESSAGE
								|| $call->type == Phone_invoice_user_item_Model::TYPE_ROAMING_SMS_MESSAGE)
						{
							$sms_count++; 
						}
						if($call->type == Phone_invoice_user_item_Model::TYPE_MMS_MESSAGE
								|| $call->type == Phone_invoice_user_item_Model::TYPE_ROAMING_MMS_MESSAGE)
						{
							$mms_count++; 
						}
					?>
					<td class="date"><?php echo $call->datetime?></td>
					<td class="called-number"><?php echo $call->number?></td>
					<td class="descrition"><?php echo $call->description?></td>
					<td class="length">
						<?php 
							if( $call->type == Phone_invoice_user_item_Model::TYPE_SMS_MESSAGE 
									|| $call->type == Phone_invoice_user_item_Model::TYPE_MMS_MESSAGE 
									|| $call->type == Phone_invoice_user_item_Model::TYPE_CONNECTION
									|| $call->type == Phone_invoice_user_item_Model::TYPE_PAY
									|| $call->type == Phone_invoice_user_item_Model::TYPE_THIRDPARTY_PAY 
									|| $call->type == Phone_invoice_user_item_Model::TYPE_ROAMING_SMS_MESSAGE
									|| $call->type == Phone_invoice_user_item_Model::TYPE_ROAMING_MMS_MESSAGE
									|| $call->type == Phone_invoice_user_item_Model::TYPE_ROAMING_CONNECTION)
							{
								echo "1 ks";
							}
							else
							{
								echo $call->length;
							}
						?>
					</td>
					<td class="price"><?php echo $call->price?></td>
					<td class="vat"><?php echo $call->vat_rate_perc?> %</td>
					<td class="price-vat"><?php echo $call->price_vat?></td>
				</tr>
				<?php endforeach ?>
				<tr class="last totals">
					<td class=""><b><?php echo __('Items total') ?><b></td>
					<td class=""><?php ?></td>
					<td class=""><?php ?></td>
					<td class="">
						<b><?php 
							if($item['totals'][0]->total_length == NULL)
							{
								echo '00:00:00';
								?><br><?php
							} 
							else 
							{ 
								echo strstr($item['totals'][0]->total_length,'.', true);
								?><br><?php
							}
							if($sms_count != 0)
							{
								echo $sms_count . " ks SMS";
								?><br><?php
							}
							if($mms_count != 0)
							{
								echo $mms_count . " ks MMS"; 
								?><br><?php
							}
							
							?></b>
					</td>
					<td class=""><b><?php echo $item['totals'][0]->total_price ?></b></td>
					<td class=""><?php  ?></td>
					<td class=""><b><?php echo $item['totals'][0]->total_price_vat ?></b></td>
				</tr>
				<br />
				<?php endforeach ?>
			</table>
		</div>
	</body>
</html>