<?php 
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method Salah !'
    ]);
    exit;
}

$errors = [];

if(!isset($_POST['book_title'])){
    $errors['book_title'] = "book_title tidak dikirim";
}else{
    // jika book_title dikirim;
    $book_title = $_POST['book_title'];
    // cek isinya benar gak min 3 karakter dan string
    // echo strlen($book_title);
    if($book_title == ''){
        $errors['book_title'] = "book_title min 3 karakter string";
    }
    // if(strlen($book_title) == 0){
    //     $errors['book_title'] = "book_title min 3 karakter string";
    // }
}


if(!isset($_POST['book_author'])){
    $errors['book_author'] = "book_author tidak dikirim";
}else{
    // jika book_title dikirim;
    $book_author = $_POST['book_author'];
    // cek isinya tidak boleh angka
    if($book_author == ''){
        $errors['book_author'] = "book_author tidak boleh kosong";
    }else{
        if(!preg_match('/^[a-zA-Z]+$/D', $book_author)){
            $errors['book_author'] = "book_author tidak boleh ada angka";
        }
    }    
}

if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data tidak valid',
        'errors' => $errors
    ]);
    exit();
}


// echo json_encode([
//     'status' => 'success',
//     'data' => [
//         'kode' => 'kode',
//     ]
// ]);






