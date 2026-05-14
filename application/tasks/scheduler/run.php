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
 * Task performs specified actions at specified time.
 * This part of system has to be added to CRON. 
 * 
 * Options:
 * - force: force execution of all tasks even if it is not scheduled
 * 
 * @package Task
 * @author Jiri Svitak
 */
class Scheduler_Run_Task extends KO7_Minion_Task
{   
    protected $_options = [
        'force' => FALSE,
        'interval' => 60
    ];
	
	/**
	 * Build validation rules for task options
	 *
	 * @param Validation $validation
	 * @return Validation
	 */
	public function build_validation(Validation $validation)
    {
        return parent::build_validation($validation)
            ->rule('force', 'boolean')
            ->rule('interval', 'numeric');
    }
    
    /**
     * Execute task
     *
     * @param array $params
     */
	protected function _execute(array $params)
	{
        $tasks_list = $this->_compile_task_list(KO7::list_files('tasks'));
        
        $tasks = [];
        
        // prepare tasks
        foreach ($tasks_list as $name)
        {
            // skip this task
            if ($name == self::convert_class_to_task($this))
                continue;
            
            $tasks[$name] = self::factory([
                'task' => $name,
                'force' => Valid::true($params['force'])
            ]);
        }
        
        while (TRUE)
        {
            $this->_info("Running tasks...");
            
            foreach ($tasks as $name => $task)
            {
                KO7_Minion_CLI::write("=== $name === ");
                $task->execute();
                
                $output = $task->output();
                $error = $task->error();
                
                if (!$output)
                    continue;
                
                if ($error)
                    Log_queue_Model::error(__("CRON task") . " $name: $output", $error);
                
                else
                    Log_queue_Model::info(__("CRON task") . " $name: $output");
            }
    		
    		// set state of module (last activation time)
    		Settings::set('cron_state', date('Y-m-d H:i:s'));
            Settings::set('cron_last_active', time());
      
            // run only once if no interval is set
            if (!$params['interval'])
                break;
      
            $this->_info("Sleeping for {$params['interval']} seconds...");
      
            sleep($params['interval']);
        }
	}
}
