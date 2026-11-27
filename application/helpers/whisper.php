<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.
 * 
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 * 
 * More info about project can be found:
 * http://www.freenetis.org/
 * 
 */

/**
 * Helper for dropdowns that search instead of listing a whole table.
 *
 * A dropdown over `users`, `members`, `devices` or `ifaces` means five to
 * twenty-six thousand options in one response - slow to build, slow to send
 * and unusable to scroll. The new frontend renders such a field as a search
 * field (Form_Dropdown::search_options()) and asks a json endpoint as the
 * user types, so it needs no options up front. The old frontend has no such
 * field and still needs the whole list.
 *
 * This decides which of the two the request is getting, so a controller can
 * serve both from one line (WHISPER-01).
 *
 * @author Jakub Juracka
 */
class whisper
{
	/**
	 * TRUE when the response goes to the new frontend, which searches.
	 *
	 * @return boolean
	 */
	public static function searches()
	{
		return Request::$accept_type == 'application/json';
	}

	/**
	 * The options a searchable dropdown starts with.
	 *
	 * The old frontend gets the whole list, as it always did. The new one
	 * gets only the option already selected - without it the field would
	 * show an empty box over a record that has a value - and searches for
	 * the rest.
	 *
	 * @param ORM $model         a fresh model to list from
	 * @param string $id_column
	 * @param string $label      column name or SQL expression for the label
	 * @param mixed $selected    the value the field arrives with, if any
	 * @param mixed $order_by    what the whole list is ordered by, as
	 *                           ORM::select_list() takes it
	 * @return array
	 */
	public static function options($model, $id_column, $label, $selected = NULL,
			$order_by = FALSE)
	{
		if (!self::searches())
		{
			return $model->select_list($id_column, $label, $order_by);
		}

		if (is_array($selected))
		{
			$selected = array_filter($selected, function ($key)
			{
				return $key !== NULL && $key !== '';
			});

			if (count($selected))
			{
				return $model->in($id_column, $selected)
						->select_list($id_column, $label, $order_by);
			}
		}
		else if ($selected !== NULL && $selected !== '' && $selected !== 0)
		{
			return $model->where($id_column, $selected)
					->select_list($id_column, $label, $order_by);
		}

		// Nothing is selected, so the answer is no options - but the model
		// still has to run a query. A field that narrows its list arrives here
		// with where() clauses already applied, and Kohana's ORM keeps those
		// on the shared Database instance until something executes: returning
		// early leaks them into whatever query runs next, which is how
		// address_points/add ended up answering 500.
		return $model->where($id_column, 0)
				->select_list($id_column, $label, $order_by);
	}

	/**
	 * The same, for a list a controller has already built.
	 *
	 * Some fields cannot list from a model in one call - the options are
	 * formatted (a subnet reads as `10.0.0.0/24: name`) or narrowed to what
	 * the record does not have yet. Those keep building their list for the old
	 * frontend and hand it here.
	 *
	 * @param array $list      id => label, as ->options() takes it
	 * @param mixed $selected  the value(s) the field arrives with, if any
	 * @return array
	 */
	public static function from_list($list, $selected = NULL)
	{
		if (!self::searches())
		{
			return $list;
		}

		$wanted = array();

		foreach ((array) $selected as $key)
		{
			if ($key !== NULL && $key !== '')
			{
				$wanted[(string) $key] = TRUE;
			}
		}

		$keep = array();

		foreach ($list as $key => $label)
		{
			// A grouped list (ORM::select_list_grouped) nests its options one
			// level down, under the group heading.
			if (is_array($label))
			{
				$group = array();

				foreach ($label as $inner_key => $inner_label)
				{
					if (isset($wanted[(string) $inner_key]))
					{
						$group[$inner_key] = $inner_label;
					}
				}

				if (count($group))
				{
					$keep[$key] = $group;
				}
			}
			else if (isset($wanted[(string) $key]))
			{
				$keep[$key] = $label;
			}
		}

		return $keep;
	}
}
