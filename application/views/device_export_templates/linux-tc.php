<?php

$ifb = array();
foreach ($result->qos_queues as $id => $qos_queue)
{
    if(is_null($qos_queue->parent))
    {
        $ifb[$id] = "ifb" . count($ifb) ?>
# redirect ingress traffic from device <?php echo $qos_queue->interface ?> to virtual device <?php echo $ifb[$id] ?> 
tc qdisc del dev <?php echo $qos_queue->interface ?> ingress
tc qdisc add dev <?php echo $qos_queue->interface ?> ingress handle ffff:
tc filter add dev <?php echo $qos_queue->interface ?> parent ffff: u32 match u32 0 0 action mirred egress redirect dev <?php echo $ifb[$id] ?> 
# create root qdisc for upload on device <?php echo $qos_queue->interface ?> 
tc qdisc del dev <?php echo $ifb[$id] ?> root
tc qdisc add dev <?php echo $ifb[$id] ?> root handle <?php echo dechex($id + 1) ?>: htb
# create root qdisc for download on device <?php echo $qos_queue->interface ?> 
tc qdisc del dev <?php echo $qos_queue->interface ?> root
tc qdisc add dev <?php echo $qos_queue->interface ?> root handle <?php echo dechex($id + 1) ?>: htb
# create parent class for upload on device <?php echo $qos_queue->interface ?> with speed <?php echo $qos_queue->upload_rate ?>bit
tc class add dev <?php echo $ifb[$id] ?> parent <?php echo dechex($id + 1) ?>: classid <?php echo dechex($id + 1) ?>:<?php echo dechex($id + 1) ?> htb rate <?php echo $qos_queue->upload_rate ?>bit
# create parent class for download on device <?php echo $qos_queue->interface ?> with speed <?php echo $qos_queue->download_rate ?>bit
tc class add dev <?php echo $qos_queue->interface ?> parent <?php echo dechex($id + 1) ?>: classid <?php echo dechex($id + 1) ?>:<?php echo dechex($id + 1) ?> htb rate <?php echo $qos_queue->download_rate ?>bit
# create main hash table filter for upload on device <?php echo $qos_queue->interface ?> 
tc filter add dev <?php echo $ifb[$id] ?> protocol all parent <?php echo dechex($id + 1) ?>: priority 1 handle 801: u32 divisor 256 
tc filter add dev <?php echo $ifb[$id] ?> protocol all parent <?php echo dechex($id + 1) ?>: priority 1 u32 match ip src any hashkey mask 0x0000ff00 at 12 link 801: 
# create main hash table filter for download on device <?php echo $qos_queue->interface ?> 
tc filter add dev <?php echo $qos_queue->interface ?> protocol all parent <?php echo dechex($id + 1) ?>: priority 1 handle 801: u32 divisor 256 
tc filter add dev <?php echo $qos_queue->interface ?> protocol all parent <?php echo dechex($id + 1) ?>: priority 1 u32 match ip dst any hashkey mask 0x0000ff00 at 16 link 801: <?php
        for($i=0; $i<256; $i++)
        {
            ?> 
# create child hash table filter for upload on device <?php echo $qos_queue->interface ?> 
tc filter add dev <?php echo $ifb[$id] ?> protocol all parent <?php echo dechex($id + 1) ?>: priority 1 handle <?php echo dechex($i + 1) ?>: u32 divisor 256 
tc filter add dev <?php echo $ifb[$id] ?> protocol all parent <?php echo dechex($id + 1) ?>: priority 1 u32 ht 801:<?php echo dechex($i) ?> match ip src any hashkey mask 0x000000ff at 12 link <?php echo dechex($i + 1) ?>: 
# create child hash table filter for download on device <?php echo $qos_queue->interface ?> 
tc filter add dev <?php echo $qos_queue->interface ?> protocol all parent <?php echo dechex($id + 1) ?>: priority 1 handle <?php echo dechex($i + 1) ?>: u32 divisor 256 
tc filter add dev <?php echo $qos_queue->interface ?> protocol all parent <?php echo dechex($id + 1) ?>: priority 1 u32 ht 801:<?php echo dechex($i) ?> match ip dst any hashkey mask 0x000000ff at 16 link <?php echo dechex($i + 1) ?>: <?php
        }
    }
    else
    {
        ?> 
# create upload class for <?php echo text::cs_utf2ascii(text::object_format($qos_queue, $qos_queue->comment)) ?> with minimum speed <?php echo $qos_queue->upload_rate ?>bit and maximum speed <?php echo $qos_queue->upload_ceil ?>bit 
tc class add dev <?php echo $ifb[$qos_queue->parent] ?> parent <?php echo dechex($qos_queue->parent + 1) ?>:<?php echo dechex($qos_queue->parent + 1) ?> classid <?php echo dechex($qos_queue->parent + 1) ?>:<?php echo dechex($id + 1) ?> htb rate <?php echo $qos_queue->upload_rate ?>bit ceil <?php echo $qos_queue->upload_ceil ?>bit 
tc qdisc add dev <?php echo $ifb[$qos_queue->parent] ?> parent <?php echo dechex($qos_queue->parent + 1) ?>:<?php echo dechex($id + 1) ?> handle <?php echo dechex($id + 1) ?>: sfq 
# create download class for <?php echo text::cs_utf2ascii(text::object_format($qos_queue, $qos_queue->comment)) ?> with minimum speed <?php echo $qos_queue->download_rate ?>bit and maximum speed <?php echo $qos_queue->download_ceil ?>bit 
tc class add dev <?php echo $qos_queue->interface ?> parent <?php echo dechex($qos_queue->parent + 1) ?>:<?php echo dechex($qos_queue->parent + 1) ?> classid <?php echo dechex($qos_queue->parent + 1) ?>:<?php echo dechex($id + 1) ?> htb rate <?php echo $qos_queue->download_rate ?>bit ceil <?php echo $qos_queue->download_ceil ?>bit 
tc qdisc add dev <?php echo $qos_queue->interface ?> parent <?php echo dechex($qos_queue->parent + 1) ?>:<?php echo dechex($id + 1) ?> handle <?php echo dechex($id + 1) ?>: sfq <?php
        foreach($qos_queue->ip_addresses as $ip_address)
        {
            $parts = explode('.', $ip_address) ?> 
# create upload filter for IP address <?php echo $ip_address ?> 
tc filter add dev <?php echo $ifb[$qos_queue->parent] ?> protocol all parent <?php echo dechex($qos_queue->parent + 1) ?>: priority 1 u32 ht <?php echo dechex($parts[2] + 1) ?>:<?php echo dechex($parts[3]) ?>: match ip src <?php echo $parts[0] ?>.<?php echo $parts[1] ?>.0.0/16 flowid <?php echo dechex($qos_queue->parent + 1) ?>:<?php echo dechex($id + 1) ?> 
# create download filter for IP address <?php echo $ip_address ?> 
tc filter add dev <?php echo $qos_queue->interface ?> protocol all parent <?php echo dechex($qos_queue->parent + 1) ?>: priority 1 u32 ht <?php echo dechex($parts[2] + 1) ?>:<?php echo dechex($parts[3]) ?>: match ip dst <?php echo $parts[0] ?>.<?php echo $parts[1] ?>.0.0/16 flowid <?php echo dechex($qos_queue->parent + 1) ?>:<?php echo dechex($id + 1) ?> <?php
        }
    }
}
?>
