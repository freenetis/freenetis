/queue simple
remove [find]
<?php foreach ($result->qos_queues as $qos_queue): ?>
add name="<?php echo text::cs_utf2ascii(text::object_format($qos_queue, $qos_queue->comment)) ?>" max-limit=<?php echo $qos_queue->upload_ceil ?>/<?php echo $qos_queue->download_ceil ?> <?php if (!is_null($qos_queue->parent)): ?>
limit-at=<?php echo $qos_queue->upload_rate ?>/<?php echo $qos_queue->download_rate ?> parent="<?php echo text::cs_utf2ascii(text::object_format($result->qos_queues[$qos_queue->parent], $result->qos_queues[$qos_queue->parent]->comment)) ?>"<?php endif ?> target=<?php echo implode(',', $qos_queue->ip_addresses) ?>

<?php endforeach ?>
