<h2><?php echo $headline ?></h2>
<?= $filter_form ?>
<br class="clear">
<?php echo html::anchor('ticket_system/add/', __('Add new ticket')) . " | " ?>
<?php echo html::anchor('ticket_system/show_all/', __('Show table')) ?>
<br class="clear">
<br />

<div id="calendar-section">
	<div id='calendar'></div>

	<div id="external-events" class="external-events">
		<div class="ext-events-title"><img src="/media/images/icons/drag_white.png"> <?= __("Not planned tickets") ?></div>
		<div class="ext-events-table" id="ext-events-table">
			<?php foreach ($new_events as $event) : ?>
				<div class='fc-event external-event' data-event='<?= json_encode($event) ?>'>
					<div class="fc-event-title"><?= $event['title'] ?></div>
				</div>
			<?php endforeach ?>
		</div>
	</div>
</div>
<div class="ext-update-info"><?= __("Auto update for") ?>: <b><span style="color: red;" id="reload_remaining_time">?</span></b></div>




<!-- JavaScript -->

<script type="text/javascript">
	var calendarEl = document.getElementById('calendar');
	// Get events
	var events = JSON.parse('<?= $events ?>');

	var Draggable = FullCalendarInteraction.Draggable;

	var external_events = document.getElementById('external-events');

	new Draggable(external_events, {
		itemSelector: '.fc-event',
		eventData: function(eventEl) {
			return {
				title: eventEl.innerText,
			};
		}
	});

	// Show whisper while hover in external-event
	$('.external-event').hover(hover_in_external_event, hover_out_external_event);

	function hover_in_external_event(obj) {
		$('.cal-popout').remove();

		var element = this;
		var el_data = $(this).data('event')

		var data = {
			title: el_data.type,
			content: el_data.description,
			phone: el_data.phone,
			id: el_data.id,
			address: el_data.address,
			info: [
				el_data.state,
				el_data.priority
			]
		};

		var el_width = $(element).width();
		var el_position = $(element).position();

		var pop = create_external_popout(data, $(element).index());

		$('#external-events').append(pop);
		pop.setAttribute("id", "popout_external_" + data.id);
	}

	function hover_out_external_event(obj) {
		var pop_id = $(this).data('event').id;
		//Destroy popout
		// $('#popout_external_' + pop_id).remove();
	}

	function hide_popouts()
	{
		// Hide all visible popouts
		$('.cal-popout').each(function(index, element) 
		{
			$('div[class*="fc-row"]').css('z-index', '1');
			$(element).remove()
		})
	}

	var calendar = new FullCalendar.Calendar(calendarEl, {
		plugins: ['interaction', 'dayGrid', 'timeGrid', 'list'],
		header: {
			left: 'prev,next today',
			center: 'title',
			right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
		},
		hiddenDays: [0, 6],
		allDayDefault: false,
		locale: 'cs',
		lang: 'cs',
		droppable: true,
		defaultDate: date('Y-m-d'),
		navLinks: true, // can click day/week names to navigate views
		businessHours: true, // display business hours
		editable: true,
		defaultTimedEventDuration: '02:00',
		forceEventDuration: true,
		events: events,
		eventClick: function(info) {
			var parent = $(info.el).closest('div[class*="fc-row"]');
			var element = $(info.el);
			var event = info.event;
			var popout = $('#popout_' + event.id);

			// Exists popout yet? Then hide...
			if ($(popout).length > 0) {
				parent.css('z-index', '1');
				//Destroy popout
				$(popout).remove();
				return;
			}

			// Hide visible popouts
			hide_popouts();

			var data = {
				title: event.extendedProps.type,
				content: event.extendedProps.description,
				address: event.extendedProps.address,
				phone: event.extendedProps.phone,
				start: event.start,
				end: event.end,
				id: event.id ? event.id : event.extendedProps.id,
				name: event.title,
				info: [
					event.extendedProps.state,
					event.extendedProps.priority
				]
			};

			var el_width = $(element).width();
			var el_position = $(element).position();
			var row_width = $(parent).width();
			var row_height = $(parent).height();
			var row_index = parent.index();

			var pop = create_popout(data, el_width, el_position, row_width, row_height, row_index);

			parent.css('z-index', '10');
			parent.append(pop);
			pop.setAttribute("id", "popout_" + event.id);
		},
		eventDrop: function(info) {
			hide_popouts();
			console.log(info);

			save_changes(info.event).then(function(data) {
				if (data == false) // If AJAX FALSE
				{
					info.revert(); // Set previous values
				}
			});
		},
		eventDragStop: function(info)  // Label ticket as NEW if moved to NEW TICKETS list
		{ 
			hide_popouts();

			var list = $('#external-events');
			var ofs = list.offset()
			var jsEvent = info.jsEvent
			var event = info.event

			// Get coordinates
			var x1 = ofs.left;
			var x2 = ofs.left + list.outerWidth(true);
			var y1 = ofs.top;
			var y2 = ofs.top + list.outerHeight(true);

			if (jsEvent.pageX >= x1 && jsEvent.pageX <= x2 &&
				jsEvent.pageY >= y1 && jsEvent.pageY <= y2) {
				// Try to change ticket state
				var data = {
					id: event.id && event.id != '' ? event.id : event.extendedProps.id,
					start: null,
					end: null,
					title: event.title,
					type: event.extendedProps.type,
					description: event.extendedProps.description,
					state: event.extendedProps.state,
					priority: event.extendedProps.priority,
					url: event.extendedProps.url
				}

				save_changes(data).then(function(response) {
					if (response == false) // If AJAX FALSE
					{
						alert("<?= __("Problem occurred during saving data") ?>")
					} else {
						// Add event to the NEW TICKETS list
						var target = $('#ext-events-table');
						var el = document.createElement('div');
						var text = document.createElement('div');

						el.classList.add('fc-event');
						el.classList.add('external-event');
						el.setAttribute("data-event", JSON.stringify(data));

						text.classList.add("fc-event-title");
						text.innerHTML = data.title;

						el.appendChild(text);
						$(target).append(el);

						$('.external-event').hover(hover_in_external_event, hover_out_external_event);

						event.remove()
					}
				});
			}
		},
		eventReceive: function(info) {
			// Set new event attributes
			var element_data = $(info.draggedEl).data('event')
			var event = info.event

			event.setAllDay(false)

			// Set event params
			event.setExtendedProp("id", element_data.id);
			event.setExtendedProp("type", element_data.type);
			event.setExtendedProp("description", element_data.description);
			event.setExtendedProp("state", element_data.state);
			event.setExtendedProp("priority", element_data.priority);
			event.setExtendedProp("url", element_data.url);

			//Remove element from list
			info.draggedEl.parentNode.removeChild(info.draggedEl);

			save_changes(event).then(function(data) {
				if (data == false) // If AJAX FALSE
				{
					alert("<?= __("Problem occured during saving data") ?>")
				}
			});

			// Remove element from list
			$(element_data).remove()
		},
		eventResize: function(info) {
			save_changes(info.event).then(function(data) {
				if (data == false) // If AJAX FALSE
				{
					info.revert(); // Set previous values
				}
			});
		}
	});

	async function set_datetime(data, element, el_width, el_position) {
		var pop = document.createElement("div");
		var start_input = document.createElement("input");
		var stop_input = document.createElement("input");

		pop.classList.add("cal-datetime-popout");

		var top_pos = el_position.top;

		$(pop).append(start_input)
		$(pop).css('left', 0);
		$(pop).css('top', top_pos);
		$(element).append(pop)

		return;

		//Set position
		if (par_index == 0) {
			var top_pos = el_position.top + 20;
			$(pop).css('top', top_pos);
		} else {
			var bottom_pos = par_height - el_position.top + 5;

			$(pop).css('bottom', bottom_pos);
		}

		if (par_width - (el_position.left + (el_width / 2)) < 200) // Right edge
		{
			$(pop).css('right', 0);
		} else if ((el_position.left + (el_width / 2)) < 200) // Left edge
		{
			$(pop).css('left', 0);
		} else // Other
		{
			$(pop).css('left', el_position.left + (el_width / 2) - 200);
		}
		return pop;
	}

	// Save datetime changes
	async function save_changes(obj) {
		var start = obj.start ? parse_datetime(obj.start) : null;
		var end = obj.end ? parse_datetime(obj.end) : null;
		var id = obj.id && obj.id != "" && obj.id != 0 ? obj.id : obj.extendedProps.id

		var params = {
			start: start,
			end: end,
			ticket_id: id
		};

		var response = await $.post("<?php echo url_lang::base() ?>/json/set_ticket_datetime/", params, function(data) {
			return data;
		});

		if (response === "true") {
			return true;
		}

		return false;
	}

	// Popout window
	function create_popout(data, el_width, el_position, par_width, par_height, par_index) 
	{
		var pop = document.createElement("div");
		var title = document.createElement("div");
		var info = document.createElement("div");
		var description = document.createElement("div");
		var address = document.createElement("div");
		var time = document.createElement("div");
		var last_line = document.createElement("div");
		var anchor = document.createElement("div");

		pop.setAttribute('id', 'popout_' + data.id);

		pop.classList.add("cal-popout");
		info.classList.add("po-info");
		title.classList.add("po-title");
		description.classList.add("po-description");
		address.classList.add("po-address");
		time.classList.add("po-time");
		last_line.classList.add("po-additional");

		var start = parse_datetime(data.start);
		var end = parse_datetime(data.end);

		var st_date = start.split(" ")[0]
		var end_date = end.split(" ")[0]
		var st_time = start.split(" ")[1]
		var end_time = end.split(" ")[1]

		if (st_date == end_date) {
			start = start.split(" ")[1]
			end = end.split(" ")[1]
		}

		if(st_date != end_date && st_time == end_time)
		{
			start = start.split(' ')[0];
			end = end.split(' ')[0];
		}

		title.innerHTML = data.title + " - " + data.name;
		description.innerHTML = "<i>" + data.content + "</i>";
		time.innerHTML = start + " - " + end;
		anchor.innerHTML = "<a target='_blank' href='" + "<?= url::base() . 'ticket_system/show/' ?>" + data.id + "'><?= __('Show ticket') ?></a>";
		last_line.classList.add("po-additional");

		$(data.info).each(function(key, obj) 
		{
			var div = document.createElement('div');

			if(key == 0)
			{
				div.innerHTML = "<a href='" + "<?= url::base() . 'ticket_system/change_ticket_state/' ?>" + data.id + "?path_qsurl=ticket_system%2Fshow_calendar'>" + obj + "</a>";
			}
			else
			{
				div.innerHTML = obj;
			}

			info.appendChild(div);
		});

		last_line.appendChild(time);
		last_line.appendChild(anchor);

		pop.appendChild(title);
		pop.appendChild(info);
		pop.appendChild(description);
		if (data.address) {
			address.innerHTML = data.address;
			pop.appendChild(address);
		}
		pop.appendChild(last_line);

		// Hide by clicking on header
		$(title).click(function(obj) {
			$('div[class*="fc-row"]').css('z-index', '1');
			$(pop).remove()
		});

		//Set position
		if (par_index == 0 || par_index == 1 || par_index == 2) {
			var top_pos = el_position.top + 20;
			$(pop).css('top', top_pos);
		} else {
			var bottom_pos = par_height - el_position.top + 5;

			$(pop).css('bottom', bottom_pos);
		}

		if (par_width - (el_position.left + (el_width / 2)) < 200) // Right edge
		{
			$(pop).css('right', 0);
		} else if ((el_position.left + (el_width / 2)) < 200) // Left edge
		{
			$(pop).css('left', 0);
		} else // Other
		{
			$(pop).css('left', el_position.left + (el_width / 2) - 200);
		}
		return pop;
	}

	// Popout window
	function create_external_popout(data, index) 
	{
		var pop = document.createElement("div");
		var title = document.createElement("div");
		var info = document.createElement("div");
		var description = document.createElement("div");
		var address = document.createElement("div");
		var anchor = document.createElement("div");
		var last_line = document.createElement("div");

		pop.setAttribute('id', 'popout_external_' + data.id);

		pop.classList.add("cal-popout");
		info.classList.add("po-info");
		title.classList.add("po-title");
		address.classList.add("po-address");
		description.classList.add("po-description");

		title.innerHTML = data.title;
		description.innerHTML = data.content;
		address.innerHTML = data.address;
		anchor.innerHTML = "<a target='_blank' href='" + "<?= url::base() . 'ticket_system/show/' ?>" + data.id + "'><?= __('Show ticket') ?></a>"

		last_line.appendChild(address);
		last_line.appendChild(anchor);

		$(data.info).each(function(key, obj) {
			var div = document.createElement('div');
			div.innerHTML = obj;

			info.appendChild(div);
		});

		$(title).click(function(obj) {
			$('div[class*="fc-row"]').css('z-index', '1');
			$(pop).remove()
		});

		pop.appendChild(title);
		pop.appendChild(info);
		pop.appendChild(description);
		pop.appendChild(last_line);

		//Set position
		$(pop).css('top', 25 + "px");
		$(pop).css('right', "102%");

		return pop;
	}

	// Parse datetime
	function parse_datetime(date) {
		var d = new Date(date);

		var day = d.getDate();
		var month = d.getMonth() + 1;
		var year = d.getFullYear();
		var hours = d.getHours().toString();
		hours = hours.length == 1 ? "0" + hours : hours;
		var min = d.getMinutes().toString();
		min = min.length == 1 ? "0" + min : min;

		return day + "." + month + "." + year + " " + hours + ":" + min;
	}

	calendar.render();

	$(".fc-bg, .fc-content-skeleton").click(function(obj) {
		$('div[class*="fc-row"]').css('z-index', '1');
		$('.cal-popout').remove()
	})

	// Reload page, if inactive for given time
	var limit_time = parseInt('<?= Settings::get("ticket_system_calendar_refresh_timeout") ?>');
	limit_time = limit_time ? limit_time : 20; // If not set, default value for 2 minutes
	var activityTimeout = setTimeout(inactive_callback, limit_time*1000);
	var start = new Date();

	// Update reload info each second
	setInterval(() => {
		$('#reload_remaining_time').html(getTimeLeft() + "s");
	}, 1000);

	function reset_timeout(){
		clearTimeout(activityTimeout);
		activityTimeout = setTimeout(inactive_callback, limit_time*1000);
		start = new Date();
	}

	function inactive_callback()
	{
		location.reload();
	}

	function getTimeLeft() {
		var t = parseInt(limit_time - ((new Date() - start)/1000))+1;

		if(t < 0)
		{
			t = 0;
		}
		else if(t > limit_time)
		{
			t = limit_time;
		}

		return t;
	}

	$(document).bind('mousemove', function(){reset_timeout()});
</script>