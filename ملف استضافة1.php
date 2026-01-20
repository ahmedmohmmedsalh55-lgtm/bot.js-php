<?php

$botToken = "8252765251:AAEkp5AZ7_4QChprvcMy3qTtZ8N9PxwsWLk";     
$admin = "5802603356";       
$apiURL = "https://api.telegram.org/bot$botToken/";

$update = json_decode(file_get_contents("php://input"), true);
$chat_id = $update['message']['chat']['id'] ?? null;
$text = $update['message']['text'] ?? '';
$document = $update['message']['document'] ?? null;
$callback = $update['callback_query'] ?? null;
$cb_data = $callback['data'] ?? null;
$cb_id = $callback['id'] ?? null;
$cb_chat = $callback['message']['chat']['id'] ?? null;

function sendMessage($chat_id, $text, $keyboard=null){
    global $apiURL;
    $data = ['chat_id'=>$chat_id,'text'=>$text,'parse_mode'=>'HTML'];
    if($keyboard) $data['reply_markup'] = json_encode($keyboard);
    file_get_contents($apiURL."sendMessage?".http_build_query($data));
}

function editMessage($chat_id, $message_id, $text, $keyboard=null){
    global $apiURL;
    $data = ['chat_id'=>$chat_id,'message_id'=>$message_id,'text'=>$text,'parse_mode'=>'HTML'];
    if($keyboard) $data['reply_markup'] = json_encode($keyboard);
    file_get_contents($apiURL."editMessageText?".http_build_query($data));
}

function userMenu($chat_id){
    $keyboard = [
        'inline_keyboard'=>[
            [['text'=>'🗂  - ملفاتك','callback_data'=>'myfiles']],
            [['text'=>'📂  -  رفع ملف ','callback_data'=>'upload']],
            [['text'=>'🔴  -  حذف ملف','callback_data'=>'delete']],
        ]
    ];
    sendMessage($chat_id,"
هلابيك عزيزي العضو 
-  -  -  -  -  -  -  -  -  -  -  -  -  -  -  -  -  -  -  -  -  -  -  -  -  
ببوت رفع ملفات PHP •
• تكدر ترفع ملفاتك من خلال هذا البوت بطريقة سهلة 🔥
", $keyboard);
}

function adminMenu($chat_id){
    $keyboard = [
        'inline_keyboard'=>[
            [['text'=>'تنظيف ملفات السيرفر','callback_data'=>'clean_server']],
            [['text'=>'عرض الملفات','callback_data'=>'list_files']],
        ]
    ];
    sendMessage($chat_id,"هلابيك حبيبي الادمن هاي لوحتك.:   ", $keyboard);
}

if($cb_data){
    switch($cb_data){
        case 'myfiles':
            $files = array_diff(scandir("files"), ['.', '..']);
            $msg = empty($files) ? "لا يوجد ملفات." : implode("\n", $files);
            editMessage($cb_chat, $callback['message']['message_id'], $msg);
        break;

        case 'upload':
            editMessage($cb_chat, $callback['message']['message_id'], "ارسل لي الملف الآن.");
        break;

        case 'delete':
            $files = array_diff(scandir("files"), ['.', '..']);
            if(empty($files)){
                editMessage($cb_chat, $callback['message']['message_id'], "لا يوجد ملفات للحذف.");
            } else {
                $keyboard = [];
                foreach($files as $f) $keyboard[] = [['text'=>$f,'callback_data'=>"delete_file|$f"]];
                editMessage($cb_chat, $callback['message']['message_id'], "اختر الملف للحذف:", ['inline_keyboard'=>$keyboard]);
            }
        break;

        case 'clean_server':
            $files = array_diff(scandir("files"), ['.', '..']);
            foreach($files as $f) unlink("files/$f");
            editMessage($cb_chat, $callback['message']['message_id'], "تم تنظيف جميع الملفات ✅");
        break;

        case 'list_files':
            $files = array_diff(scandir("files"), ['.', '..']);
            $msg = empty($files) ? "لا يوجد ملفات." : implode("\n", $files);
            editMessage($cb_chat, $callback['message']['message_id'], $msg);
        break;
    }
    
    if(strpos($cb_data,"delete_file|")!==false){
        $file = explode("|",$cb_data)[1];
        if(file_exists("files/$file")){
            unlink("files/$file");
            editMessage($cb_chat, $callback['message']['message_id'], "تم حذف الملف: $file ✅");
        } else {
            editMessage($cb_chat, $callback['message']['message_id'], "الملف غير موجود!");
        }
    }
    exit;
}

if($text=="/start"){
    if($chat_id==$admin){
        adminMenu($chat_id);
        userMenu($chat_id);
    } else {
        userMenu($chat_id);
    }
}

if($document){
    $file_id = $document['file_id'];
    $file_info = json_decode(file_get_contents($apiURL."getFile?file_id=$file_id"), true);
    $file_path = $file_info['result']['file_path'];
    $file_content = file_get_contents("https://api.telegram.org/file/bot$botToken/$file_path");
    if(!is_dir("files")) mkdir("files");
    file_put_contents("files/".$document['file_name'], $file_content);
    sendMessage($chat_id,"تم رفع الملف بنجاح ✅");
}
?>