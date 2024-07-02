<?php
/**
 * @package     local_socialwall
 * @developer   Databox Technologies Pvt Ltd
 */

use Kreait\Firebase\Exception\FirebaseException;
use Kreait\Firebase\Exception\MessagingException;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging;
use Kreait\Firebase\ServiceAccount;
use GuzzleHttp\Client;

defined('MOODLE_INTERNAL') || die();
require_once(dirname(__FILE__) . '/../../../fop-lib.php');
require_once(dirname(__FILE__) . '/../../course_pool/lib.php');
require_once(dirname(__FILE__) . '/../../hierarchy/lib.php');


class socialwall_notification
{

    protected $endpoint;
    protected $topic;
    protected $data;
    protected $notification;

    public function __construct()
    {
        $this->endpoint = "https://fcm.googleapis.com/fcm/send";
    }

    public function socialwall_notification_get_users(){
        global $DB;
       $comments= $DB->get_records('local_social_wall_postcommnt',["notification_sync_status"=>0]);

       foreach ($comments as $comment){

          $commentUser=$DB->get_record('user',["id"=>$comment->created_by]) ;
          $post=$DB->get_record('local_social_wall_post',["id"=>$comment->postid]) ;
           if($commentUser && $post){
              var_dump($comment->node);
              var_dump($post->post);
              $node = hierarchy_get_node($comment->node);
              $path = hierarchy_get_path_by_node_str($node);
                  //$users = $DB->get_records_select("user", "hierarchy LIKE ?",[$path], '', "id,firstname,lastname,aim,department,idnumber");
                  $users = $DB->get_records_sql("select nt.* from {user} as u inner join {local_social_wall_noti_token}  as nt on u.id = nt.userid  where hierarchy LIKE ?", [$path]);
                  foreach ($users as $user){
                      $message = $commentUser->firstname ." ". $commentUser->lastname ." commented on, {$post->title}";
                      $this->notification($message,$comment->comment);
                      $this->send($user->token);
                  }
          }
           $comment->notification_sync_status =1;
           $DB->update_record('local_social_wall_postcommnt',$comment);
       }
    }


    public function notification($title,$message)
    {
        $this->notification =  [
            "title" => $title,
            "body" =>$message,
        ];
        return $this;
    }


    public function send($token){
            global $CFG;

        if(isset($CFG->firebase)){
            $server_key = $CFG->firebase;
        }else{
           var_dump('firebase token not found');
        }

        $headers = [
            'Authorization' => 'key='.$server_key,
            'Content-Type'  => 'application/json',
        ];
        $fields = [
            'to'=>$token,
            'content-available' => true,
            'priority' => 'high',
           'notification'=>$this->notification,
        ];

       // $fields = ["message"=>$fields];
        $fields = json_encode ( $fields );
        var_dump($fields);
        $client = new Client();

        try{
            $request = $client->post($this->endpoint,[
                'headers' => $headers,
                "body" => $fields,
            ]);
            $response = $request->getBody();
            return $response;
        }
        catch (Exception $e){
            var_dump($e);
            return $e;
        }

    }
}
