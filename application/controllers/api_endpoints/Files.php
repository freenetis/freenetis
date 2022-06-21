<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is release under GPLv3 licence.
 *
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 *
 * More info about project can be found:
 * http://www.freenetis.org/
 *
 */

use \phpaxrs\http\ResponseBuilder;

/**
 * The "Monitoring_Status_Api" end point class 
 * that provides monitoring data
 * for using for example in mobile app
 * at API path "/monitoring/status".
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Files_Api
{
    /**
     * @GET
     * @Path(/get/{id:\d+})
     */
    public function get($id)
    {
        $file = new File_Model($id);

        if(!$file->id)
        {
            return ResponseBuilder::not_found();
        }

        $thumbnail = new File_model($file->file_id);

        return array
        (
            'id' => $file->id,
            'name' => $file->name,
            'comment' => $file->comment,
            'url' => url::base() . 'media/upload/' . $file->path,
            'thumbnail_url' => $thumbnail->id ? url::base() . 'media/upload/' . $thumbnail->path : ""
        );
    }

    /**
     * @GET
     * @Path(/delete/{id:\d+})
     */
    public function delete($id)
    {
        $file = new File_Model($id);

        if(!$file->id)
        {
            return ResponseBuilder::not_found();
        }

        // přidat ověření přístupu

        $file->delete_throwable();
    }

    /**
     * @POST
     * @Path(/edit)
     */
    public function edit($data)
    {
        $id = isset($data['id']) ? $data['id'] : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;

        $file = new File_Model($id);

        if(!$file->id)
        {
            return ResponseBuilder::not_found();
        }

        try
        {
            $file->comment = $comment;
            $file->save_throwable();
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error();
        }
        
        return ResponseBuilder::no_content();     
    }

    /**
     * Returns address point photos
     * 
     * @GET
     * @Path(/address_point_photos/{id:\d+})
     */
    public function get_ap_photos($id)
    {
        $ap_model = new Address_point_Model($id);

        if(!$ap_model)
        {
            return ResponseBuilder::not_found();
        }

        $files = $ap_model->get_photos_by_address_point($id);

        $result = array();

        foreach($files as $f)
        {
            $result[] = array
            (
                'id' => $f->id,
                'name' => $f->name,
                'comment' => $f->comment,
                'url' => url::base() . 'media/upload/' . $f->path,
                'thumbnail_url' => url::base() . 'media/upload/' . $f->thumbnail_path,
            );
        }

        return $result;
    }

    /**
     * @POST
     * @Path(/add)
     */
    public function add($data)
    {
        $type = isset($data['type']) ? $data['type'] : NULL;
        $file = isset($data['file']) ? $data['file'] : NULL;
        $address_point_id = isset($data['address_point_id']) ? $data['address_point_id'] : NULL;
        $fileName = isset($data['name']) ? text::cs_utf2ascii($data['name']) : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;
        $username = isset($data['username']) ? $data['username'] : NULL;

        $api_acc_model = new Api_account_Model();
        $api_user = $api_acc_model->find_by_username($username);

        $ap = new Address_point_Model($address_point_id);

        if(!$type || !$api_user->user)
        {   
            return ResponseBuilder::not_found();
        }

        if(!$fileName || text::trim($fileName == ''))
        {
            $fileName = strtotime('now');
        }

        $tmp_file_path = Config::get('files_basepath') . $fileName;

        try
        {
            // Decode file and save to temporary folder
            $tmp_file = fopen($tmp_file_path, 'wb');
            fwrite($tmp_file, base64_decode($file));
            fclose($tmp_file);

            $target_folder = Config::get('files_basepath');

            $extension = NULL;

            $ap->transaction_start();

            switch($type)
            {
                case 'image':
                    $thumbnailWidth = 120;
                    // Saves address point photo
                    if ($ap->id && File_Model::check_path($address_point_id, 'address_points_photos'))
                    {
                        $target_folder .= 'address_points_photos/' . $address_point_id . '/';
                        $extension = '.jpg';
                        $target_file_path = $target_folder . $fileName;

                        $iterator = 1;
                        $file_append = '';
                        do
                        {
                            $exists = file_exists($target_file_path . $file_append . $extension);

                            if($exists)
                            {
                                $file_append = '('. $iterator++ . ')';
                            }
                        }
                        while ($exists);

                        $target_file_path = $target_file_path . $file_append;

                        // Make thumbnail
                        $thumbnail_file = imagecreatefromjpeg($tmp_file_path);
                        
                        list($width, $height) = getimagesize($tmp_file_path);
                        $newHeight = ($height / $width) * $thumbnailWidth;

                        $tmp = imagecreatetruecolor($thumbnailWidth, $newHeight);
                        imagecopyresampled($tmp, $thumbnail_file, 0, 0, 0, 0, $thumbnailWidth, $newHeight, $width, $height);
                        
                        // Save thumbnail
                        $thumbnail_path =  $target_file_path . '_thumbnail' . $extension;
                        imagejpeg($tmp, $thumbnail_path);

                        // Move final file
                        rename($tmp_file_path, $target_file_path . $extension);

                        // Save Thumbnail record to the DB
                        $file_thumbnail = new File_Model();
                        $file_thumbnail->comment = $comment;
                        $file_thumbnail->mime = "image/jpeg";
                        $file_thumbnail->path = str_replace(Config::get('files_basepath'), '', $thumbnail_path);
                        $file_thumbnail->name = $fileName . '_thumbnail' . $extension;                        ;
                        $file_thumbnail->size = filesize($thumbnail_path);
                        $file_thumbnail->hash = sha1_file($thumbnail_path, true);
                        $file_thumbnail->creator_id = $api_user->user->id;
                        $file_thumbnail->file_category_id = File_category_Model::T_IMAGE_THUMBNAILS;

                        $file_thumbnail->save_throwable();

                        // Save file record to the DB
                        $file = new File_Model();
                        $file->comment = $comment;
                        $file->mime = "image/jpeg";
                        $file->file_id = $file_thumbnail->id;
                        $file->path = str_replace(Config::get('files_basepath'), '', $target_file_path . $extension);
                        $file->name = $fileName . $extension;
                        $file->size = filesize($target_file_path . $extension);
                        $file->hash = sha1_file($target_file_path . $extension, true);
                        $file->creator_id = $api_user->user->id;
                        $file->file_category_id = File_category_Model::T_DEVICE_PHOTOS;

                        $file->save_throwable();
                        
                        $ap->add($file);	

                        $ap->save_throwable();
                        
                        $ap->transaction_commit();
                    }
                    else
                    {
                        throw new Exception();
                    }
                    break;
            }
        }
        catch(Exception $e)
        {
            $ap->transaction_rollback();
            unlink($tmp_file_path);
            return ResponseBuilder::server_error($e);
        }

        return ResponseBuilder::no_content();
    }
}
