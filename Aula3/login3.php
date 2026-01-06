<?php
session_start();
require 'db.php';

// Processar login
if (isset($_POST['login'])) {
    $emailOuNome = $mysqli->real_escape_string($_POST['emailOuNome']);
    $senha = $_POST['senha'];
    
    $query = "SELECT * FROM usuarios WHERE (email = '$emailOuNome' OR nome = '$emailOuNome' OR username = '$emailOuNome') AND ativo = 1";
    $result = $mysqli->query($query);
    
    if ($result->num_rows == 1) {
        $usuario = $result->fetch_assoc();
        if (password_verify($senha, $usuario['senha'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['nome'] = $usuario['nome'];
            $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
            $_SESSION['cargo'] = $usuario['cargo'];
            
            header("Location: index1.php");
            exit();
        } else {
            $erroLogin = "Senha incorreta!";
        }
    } else {
        $erroLogin = "Usuário não encontrado ou inativo!";
    }
}

// Dados para os selects
$paisesAfricaAustral = [
    'Moçambique', 'África do Sul', 'Angola', 'Botswana', 'Comores', 
    'Eswatini', 'Lesoto', 'Madagáscar', 'Malawi', 'Maurícia', 
    'Namíbia', 'Seicheles', 'Zâmbia', 'Zimbabwe'
];

$provinciasMocambique = [
    'Sul' => ['Maputo Cidade', 'Maputo Província', 'Gaza', 'Inhambane'],
    'Centro' => ['Sofala', 'Manica', 'Tete', 'Zambézia'],
    'Norte' => ['Nampula', 'Cabo Delgado', 'Niassa']
];

$distritosPorProvincia = [
    'Maputo Cidade' => ['KaMpfumo', 'Nlhamankulu', 'KaMaxakeni', 'KaMavota', 'KaMubukwana', 'KaTembe', 'KaNyaka'],
    'Maputo Província' => ['Boane', 'Magude', 'Manhiça', 'Marracuene', 'Matutuine', 'Moamba', 'Namaacha'],
    'Gaza' => ['Bilene', 'Chibuto', 'Chicualacuala', 'Chigubo', 'Chókwè', 'Guijá', 'Mabalane', 'Manjacaze', 'Massangena', 'Massingir', 'Xai-Xai'],
    // Adicione os outros distritos para cada província
];

$bairrosPorDistrito = [
    'KaMpfumo' => ['Central A', 'Central B', 'Central C', 'Sommerschield', 'Polana', 'Coop', 'Alto Maé'],
    'Nlhamankulu' =>  ['Alto Maé', 'Malhangalene', 'Coop', 'Xipamanine', 'Minkadjuine', 'Chamanculo', 'Museu'],
    'KaMaxakeni' => ['Costa do Sol', 'Triunfo', 'Jardim', 'Feriassoro e Brito', 'Milagre', 'Polana Caniço', 'Sommerschield'], 
    'KaMavota' => ['Mavalane', 'FPLM', 'Laulane', '3 de Fevereiro', 'Mahotas', 'Zimpeto', 'Albazine', 'George Dimitrov'],
    'KaMubukwana' => ['Magoanine', 'Jardim', 'George Dimitrov', 'Inhagoia', 'Munhava', 'Chamanculo', 'Maxaquene'],
    'KaTembe' => ['Tembe', 'Incassane', 'Guachene', 'Necasse', 'Mazivila', 'Ncumbe'],
    'KaNyaka' =>['Inguide', 'Ribjene', 'Nhaquene', 'Tequesse', 'Chale'],

      // Maputo Província
    'Boane'=> ['Boane Sede', 'Matsinho', 'Messano', 'Tihovene', 'Matsavana'],
    'Magude'=> ['Magude Sede', 'Mahel', 'Mapulanguene', 'Motaze', 'Panjane'],
    'Manhiça'=> ['Manhiça Sede', 'Calanga', 'Ilha Josina Machel', 'Maluana', 'Xinavane'],
    'Marracuene'=> ['Marracuene Sede', 'Machubo', 'Muntanhane', 'Nhongonhane', 'Chiluane'],
    'Matutuine'=> ['Bela Vista', 'Catuane', 'Zitundo', 'Mazivila', 'Nalazi'],
    'Moamba'=> ['Moamba Sede', 'Pessene', 'Sabie', 'Lebelene', 'Namaacha'],
    'Namaacha'=> ['Namaacha Sede', 'Changalane', 'Lumbo', 'Mahanhane', 'Matsapha'],
    
    // Gaza
    'Bilene'=> ['Bilene Sede', 'Macia', 'Messano', 'Praia do Bilene', 'Chissano'],
    'Chibuto'=> ['Chibuto Sede', 'Godide', 'Lionde', 'Malehice', 'Chaimite'],
    'Chicualacuala'=> ['Chicualacuala Sede', 'Mapai', 'Pafuri', 'Mabalane', 'Canicado'],
    'Chigubo'=> ['Chigubo Sede', 'Ntlavane', 'Mubangoene', 'Chigubo', 'Muzamane'],
    'Chókwè'=> ['Chókwè Sede', 'Lionde', 'Macarretane', 'Xilembene', 'Guijá'],
    'Guijá'=> ['Guijá Sede', 'Canicado', 'Chivonguene', 'Nalazi', 'Chigubo'],
    'Mabalane'=> ['Mabalane Sede', 'Combomune', 'Ngala', 'Ntlavane', 'Chicualacuala'],
    'Manjacaze'=> ['Manjacaze Sede', 'Chibabel', 'Chidenguele', 'Chizumbane', 'Xilembene'],
    'Massangena'=> ['Massangena Sede', 'Chitobe', 'Mpai', 'Chigubo', 'Ntlavane'],
    'Massingir'=> ['Massingir Sede', 'Mavodze', 'Chissano', 'Canicado', 'Macarretane'],
    'Xai-Xai'=> ['Xai-Xai Sede', 'Chongoene', 'Praia do Xai-Xai', 'Zongoene', 'Chidenguele'],
    
    // Inhambane
    'Funhalouro'=> ['Funhalouro Sede', 'Tome', 'Dindela', 'Mangue', 'Nhanombe'],
    'Govuro'=> ['Govuro Sede', 'Save', 'Nhachengue', 'Bandua', 'Dindela'],
    'Homoine'=> ['Homoine Sede', 'Panda', 'Inharrime', 'Zimane', 'Mocumbi'],
    'Inharrime'=> ['Inharrime Sede', 'Nhamacoa', 'Mocumbi', 'Zimane', 'Panda'],
    'Inhassoro'=> ['Inhassoro Sede', 'Bazaruto', 'Vilanculos', 'Mucovo', 'Pambarra'],
    'Jangamo'=> ['Jangamo Sede', 'Nhachengue', 'Mocumbi', 'Zimane', 'Panda'],
    'Mabote'=> ['Mabote Sede', 'Zimane', 'Nhachengue', 'Save', 'Bandua'],
    'Massinga'=> ['Massinga Sede', 'Chicomo', 'Zimane', 'Nhachengue', 'Save'],
    'Morrumbene'=> ['Morrumbene Sede', 'Chicomo', 'Zimane', 'Nhachengue', 'Save'],
    'Panda'=> ['Panda Sede', 'Zimane', 'Nhachengue', 'Save', 'Bandua'],
    'Vilankulo'=> ['Vilankulo Sede', 'Bazaruto', 'Mucovo', 'Pambarra', 'Chicomo'],
    'Zavala'=> ['Zavala Sede', 'Quissico', 'Chicomo', 'Zimane', 'Nhachengue'],
    
    // Sofala
    'Beira'=> ['Macuti', 'Munhava', 'Matacuane', 'Pontagêa', 'Esturro', 'Maquinino', 'Inhamízua'],
    'Búzi'=> ['Búzi Sede', 'Estaquinha', 'Bandua', 'Nhampoca', 'Guara-Guara'],
    'Caia'=> ['Caia Sede', 'Murraça', 'Sena', 'Chupanga', 'Muanza'],
    'Chemba'=> ['Chemba Sede', 'Chiramba', 'Murraça', 'Nhampoca', 'Bandua'],
    'Cheringoma'=> ['Cheringoma Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Chibabava'=> ['Chibabava Sede', 'Goonda', 'Nhampoca', 'Bandua', 'Guara-Guara'],
    'Dondo'=> ['Dondo Sede', 'Mafambisse', 'Nhampoca', 'Bandua', 'Guara-Guara'],
    'Gorongosa'=> ['Gorongosa Sede', 'Vanduzi', 'Nhampoca', 'Bandua', 'Guara-Guara'],
    'Machanga'=> ['Machanga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Maringué'=> ['Maringué Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Marromeu'=> ['Marromeu Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Muanza'=> ['Muanza Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nhamatanda'=> ['Nhamatanda Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Manica
    'Bárue'=> ['Bárue Sede', 'Bandua', 'Nhampoca', 'Guara-Guara', 'Estaquinha'],
    'Gondola'=> ['Gondola Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Guro'=> ['Guro Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Machaze'=> ['Machaze Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Macossa'=> ['Macossa Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Manica'=> ['Manica Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mossurize'=> ['Mossurize Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Sussundenga'=> ['Sussundenga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Tambara'=> ['Tambara Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Vanduzi'=> ['Vanduzi Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Tete
    'Angónia'=> ['Angónia Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Cahora-Bassa'=> ['Cahora-Bassa Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Changara'=> ['Changara Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Chifunde'=> ['Chifunde Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Chiuta'=> ['Chiuta Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Macanga'=> ['Macanga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Magoé'=> ['Magoé Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Marávia'=> ['Marávia Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Moatize'=> ['Moatize Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mutarara'=> ['Mutarara Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Tete'=> ['Tete Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Zumbo'=> ['Zumbo Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Zambézia
    'Alto Molócue'=> ['Alto Molócue Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Chinde'=> ['Chinde Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Gilé'=> ['Gilé Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Gurué'=> ['Gurué Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Ile'=> ['Ile Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Inhassunge'=> ['Inhassunge Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Luabo'=> ['Luabo Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Lugela'=> ['Lugela Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Maganja da Costa'=> ['Maganja da Costa Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Milange'=> ['Milange Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mocuba'=> ['Mocuba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mopeia'=> ['Mopeia Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Morrumbala'=> ['Morrumbala Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Namacurra'=> ['Namacurra Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Namarroi'=> ['Namarroi Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nicoadala'=> ['Nicoadala Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Pebane'=> ['Pebane Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Quelimane'=> ['Quelimane Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Nampula
    'Angoche'=> ['Angoche Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Eráti'=> ['Eráti Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Ilha de Moçambique'=> ['Ilha de Moçambique Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Lalaua'=> ['Lalaua Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Larde'=> ['Larde Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Liúpo'=> ['Liúpo Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Malema'=> ['Malema Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Meconta'=> ['Meconta Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mecubúri'=> ['Mecubúri Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Memba'=> ['Memba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mogincual'=> ['Mogincual Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mogovolas'=> ['Mogovolas Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Moma'=> ['Moma Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Monapo'=> ['Monapo Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mossuril'=> ['Mossuril Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Muecate'=> ['Muecate Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Murrupula'=> ['Murrupula Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nacala-a-Velha'=> ['Nacala-a-Velha Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nacala-Porto'=> ['Nacala-Porto Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nampula'=> ['Nampula Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Rapale'=> ['Rapale Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Ribáuè'=> ['Ribáuè Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Cabo Delgado
    'Ancuabe'=> ['Ancuabe Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Balama'=> ['Balama Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Chiúre'=> ['Chiúre Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Ibo'=> ['Ibo Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Macomia'=> ['Macomia Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mecúfi'=> ['Mecúfi Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Meluco'=> ['Meluco Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mocímboa da Praia'=> ['Mocímboa da Praia Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Montepuez'=> ['Montepuez Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mueda'=> ['Mueda Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Muidumbe'=> ['Muidumbe Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Namuno'=> ['Namuno Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nangade'=> ['Nangade Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Palma'=> ['Palma Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Pemba'=> ['Pemba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Quissanga'=> ['Quissanga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Niassa
    'Cuamba'=> ['Cuamba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Lago'=> ['Lago Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Lichinga'=> ['Lichinga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Majune'=> ['Majune Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mandimba'=> ['Mandimba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Marrupa'=> ['Marrupa Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Maúa'=> ['Maúa Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mavago'=> ['Mavago Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mecanhelas'=> ['Mecanhelas Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mecula'=> ['Mecula Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Metarica'=> ['Metarica Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Muembe'=> ['Muembe Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Ngauma'=> ['Ngauma Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nipepe'=> ['Nipepe Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Sanga'=> ['Sanga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha']
  
    // Adicione os bairros para cada distrito
];

// Processar login (mesmo código anterior)
if (isset($_POST['login'])) {
    // ... (código de login anterior)
}

// Processar cadastro
if (isset($_POST['cadastrar'])) {
    $nome = $mysqli->real_escape_string($_POST['nome']);
    $email = $mysqli->real_escape_string($_POST['email']);
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $apelido = $mysqli->real_escape_string($_POST['apelido']);
    $dataNascimento = $mysqli->real_escape_string($_POST['data_nascimento']);
    $sexo = $mysqli->real_escape_string($_POST['sexo']);
    $username = $mysqli->real_escape_string($_POST['username']);
    $pais_id = isset($_POST['pais']) ? (int)$_POST['pais'] : 0;
    $provincia_id = isset($_POST['provincia']) ? (int)$_POST['provincia'] : 0;
    $distrito_id = isset($_POST['distrito']) ? (int)$_POST['distrito'] : 0;
    $bairro_id = isset($_POST['bairro']) ? (int)$_POST['bairro'] : 0;
    
    // Verificar se email ou username já existem (mesmo código anterior)
    // ... (código de verificação anterior)

      if ($result->num_rows > 0) {
        $erroCadastro = "Email ou nome de usuário já cadastrado!";
    } else {
    
    // Inserir no banco de dados com os novos campos
    $query = "INSERT INTO usuarios (nome, email, senha, nivel_acesso, data_cadastro, ativo, apelido, data_nascimento, sexo, username, cargo, pais_id, provincia_id, distrito_id, bairro_id) 
             VALUES ('$nome', '$email', '$senha', 'funcionario', NOW(), 1, '$apelido', '$dataNascimento', '$sexo', '$username', 'funcionario', $pais_id, $provincia_id, $distrito_id, $bairro_id)";
    
    // ... (restante do código de cadastro)

     if ($mysqli->query($query)) {
            $sucessoCadastro = "Cadastro realizado com sucesso! Por favor, faça login.";
            echo "<script>setTimeout(function(){ document.getElementById('login-form').classList.add('active'); }, 1000);</script>";
        } else {
            $erroCadastro = "Erro ao cadastrar usuário!";
        }
    }

}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="css/style3.css">
     <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

  
</head>
<body>
    <div class="container" id="login-form">
        <div class="user">
            <div class="img-box">
                <img src="https://cdn-icons-png.flaticon.com/512/3209/3209198.png" alt="Login Image" class="animate__animated animate__pulse animate__infinite animate__slower">
                <div class="waves"></div>
                <div class="bubbles">
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                </div>
            </div>
            
            <div class="form-box signin-form">
                <form action="" method="POST">
                    <h2 class="animate__animated animate__fadeInDown">Login</h2>
                    <?php if(isset($erroLogin)): ?>
                        <div class="error animate__animated animate__shakeX"><?php echo $erroLogin; ?></div>
                    <?php endif; ?>
                    <?php if(isset($sucessoCadastro)): ?>
                        <div class="success animate__animated animate__fadeIn"><?php echo $sucessoCadastro; ?></div>
                    <?php endif; ?>
                    <input type="text" name="emailOuNome" placeholder="Email, Nome ou Username" required class="animate__animated animate__fadeIn animate__delay-1s">
                    <input type="password" name="senha" placeholder="Senha" required class="animate__animated animate__fadeIn animate__delay-2s">
                    <button type="submit" name="login" class="btn animate__animated animate__fadeIn animate__delay-3s">Entrar</button>
                    <div class="link animate__animated animate__fadeIn animate__delay-4s">
                        Não tem uma conta? <a href="#" id="signup-link">Cadastre-se</a>
                    </div>
                </form>
            </div>
            
            <div class="form-box signup-form">
                <form action="" method="POST" id="cadastroForm">
                    <h2 class="animate__animated animate__fadeInDown">Cadastro</h2>
                    <?php if(isset($erroCadastro)): ?>
                        <div class="error animate__animated animate__shakeX"><?php echo $erroCadastro; ?></div>
                    <?php endif; ?>
                    
                    <input type="text" name="nome" placeholder="Nome Completo" required class="animate__animated animate__fadeIn">
                    <input type="text" name="username" placeholder="Nome de Usuário" required class="animate__animated animate__fadeIn">
                    <input type="email" name="email" placeholder="Email" required class="animate__animated animate__fadeIn">
                    <input type="password" name="senha" placeholder="Senha" required class="animate__animated animate__fadeIn">
                    <input type="text" name="apelido" placeholder="Apelido (Opcional)" class="animate__animated animate__fadeIn">
                    <input type="date" name="data_nascimento" placeholder="Data de Nascimento" class="animate__animated animate__fadeIn">
                    
                    <select name="sexo" class="animate__animated animate__fadeIn">
                        <option value="">Selecione o sexo</option>
                        <option value="masculino">Masculino</option>
                        <option value="feminino">Feminino</option>
                        <option value="outro">Outro</option>
                    </select>
                    
                    <!-- Select de País -->
                    <select name="pais" id="pais" class="animate__animated animate__fadeIn" required>
                        <option value="">Selecione o País</option>
                        <?php foreach($paisesAfricaAustral as $pais): ?>
                            <option value="<?php echo $pais; ?>"><?php echo $pais; ?></option>
                        <?php endforeach; ?>
                    </select>
                    
                    <!-- Container para Províncias (aparece apenas se Moçambique for selecionado) -->
                    <div id="provinciaContainer" class="dynamic-select">
                        <h4>Zona Sul</h4>
                        <?php foreach($provinciasMocambique['Sul'] as $provincia): ?>
                            <input type="radio" name="provincia" id="prov_<?php echo str_replace(' ', '_', $provincia); ?>" value="<?php echo $provincia; ?>">
                            <label for="prov_<?php echo str_replace(' ', '_', $provincia); ?>"><?php echo $provincia; ?></label><br>
                        <?php endforeach; ?>
                        
                        <h4>Zona Centro</h4>
                        <?php foreach($provinciasMocambique['Centro'] as $provincia): ?>
                            <input type="radio" name="provincia" id="prov_<?php echo str_replace(' ', '_', $provincia); ?>" value="<?php echo $provincia; ?>">
                            <label for="prov_<?php echo str_replace(' ', '_', $provincia); ?>"><?php echo $provincia; ?></label><br>
                        <?php endforeach; ?>
                        
                        <h4>Zona Norte</h4>
                        <?php foreach($provinciasMocambique['Norte'] as $provincia): ?>
                            <input type="radio" name="provincia" id="prov_<?php echo str_replace(' ', '_', $provincia); ?>" value="<?php echo $provincia; ?>">
                            <label for="prov_<?php echo str_replace(' ', '_', $provincia); ?>"><?php echo $provincia; ?></label><br>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Container para Distritos -->
                    <div id="distritoContainer" class="dynamic-select">
                        <select name="distrito" id="distrito" disabled>
                            <option value="">Selecione o Distrito</option>
                        </select>
                    </div>
                    
                    <!-- Container para Bairros -->
                    <div id="bairroContainer" class="dynamic-select">
                        <select name="bairro" id="bairro" disabled>
                            <option value="">Selecione o Bairro</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="cadastrar" class="btn animate__animated animate__fadeIn animate__delay-1s">Cadastrar</button>
                    <div class="link animate__animated animate__fadeIn animate__delay-2s">
                        Já tem uma conta? <a href="#" id="signin-link">Faça login</a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="toggle-btn" id="toggle-btn">
            <i class="fas fa-arrow-right"></i>
        </div>
    </div>

    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script>
        const container = document.getElementById('login-form');
        const signupLink = document.getElementById('signup-link');
        const signinLink = document.getElementById('signin-link');
        const toggleBtn = document.getElementById('toggle-btn');
        
        // Animações ao alternar entre login e cadastro
        signupLink.addEventListener('click', () => {
            container.classList.add('active');
            animateFormElements('signup-form');
        });
        
        signinLink.addEventListener('click', () => {
            container.classList.remove('active');
            animateFormElements('signin-form');
        });
        
        toggleBtn.addEventListener('click', () => {
            const isActive = container.classList.toggle('active');
            const formType = isActive ? 'signup-form' : 'signin-form';
            animateFormElements(formType);
        });
        
        function animateFormElements(formType) {
            const form = document.querySelector(`.${formType}`);
            const elements = form.querySelectorAll('input, select, button, .link');
            
            elements.forEach((el, index) => {
                setTimeout(() => {
                    el.classList.add('animate__animated', 'animate__fadeIn');
                    el.style.animationDelay = `${index * 0.1}s`;
                    
                    // Remove a classe após a animação para poder reutilizar
                    setTimeout(() => {
                        el.classList.remove('animate__animated', 'animate__fadeIn');
                        el.style.animationDelay = '';
                    }, 1000);
                }, 50);
            });
        }
        
        // Verificar se há mensagem de sucesso no cadastro e mostrar o formulário de login
        <?php if(isset($sucessoCadastro)): ?>
            setTimeout(() => {
                container.classList.add('active');
                animateFormElements('signin-form');
            }, 1000);
        <?php endif; ?>
        
        // Lógica para os selects dinâmicos
        const paisSelect = document.getElementById('pais');
        const provinciaContainer = document.getElementById('provinciaContainer');
        const distritoContainer = document.getElementById('distritoContainer');
        const bairroContainer = document.getElementById('bairroContainer');
        const distritoSelect = document.getElementById('distrito');
        const bairroSelect = document.getElementById('bairro');
        
        // Dados fictícios - substitua pelos dados reais do seu banco de dados
        const distritosPorProvincia = <?php echo json_encode($distritosPorProvincia); ?>;
        const bairrosPorDistrito = <?php echo json_encode($bairrosPorDistrito); ?>;
        
        paisSelect.addEventListener('change', function() {
            if (this.value === 'Moçambique') {
                provinciaContainer.classList.add('show');
                
                // Adiciona evento para os radios de província
                document.querySelectorAll('input[name="provincia"]').forEach(radio => {
                    radio.addEventListener('change', function() {
                        if (this.checked) {
                            updateDistritos(this.value);
                        }
                    });
                });
            } else {
                provinciaContainer.classList.remove('show');
                distritoContainer.classList.remove('show');
                bairroContainer.classList.remove('show');
                distritoSelect.disabled = true;
                bairroSelect.disabled = true;
            }
        });
        
        function updateDistritos(provincia) {
            distritoContainer.classList.add('show');
            distritoSelect.disabled = false;
            distritoSelect.innerHTML = '<option value="">Selecione o Distrito</option>';
            
            if (distritosPorProvincia[provincia]) {
                distritosPorProvincia[provincia].forEach(distrito => {
                    const option = document.createElement('option');
                    option.value = distrito;
                    option.textContent = distrito;
                    distritoSelect.appendChild(option);
                });
            }
            
            // Limpa os bairros quando muda o distrito
            bairroContainer.classList.remove('show');
            bairroSelect.disabled = true;
            bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
            
            // Adiciona evento para o select de distrito
            distritoSelect.addEventListener('change', function() {
                if (this.value) {
                    updateBairros(this.value);
                }
            });
        }
        
        function updateBairros(distrito) {
            bairroContainer.classList.add('show');
            bairroSelect.disabled = false;
            bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
            
            if (bairrosPorDistrito[distrito]) {
                bairrosPorDistrito[distrito].forEach(bairro => {
                    const option = document.createElement('option');
                    option.value = bairro;
                    option.textContent = bairro;
                    bairroSelect.appendChild(option);
                });
            }
        }
        
        // Efeito de hover nos cards de província
        document.addEventListener('DOMContentLoaded', function() {
            const provinciaRadios = document.querySelectorAll('input[name="provincia"]');
            
            provinciaRadios.forEach(radio => {
                const label = document.querySelector(`label[for="${radio.id}"]`);
                
                label.style.display = 'inline-block';
                label.style.padding = '8px 15px';
                label.style.margin = '5px';
                label.style.borderRadius = '20px';
                label.style.backgroundColor = '#f0f8ff';
                label.style.cursor = 'pointer';
                label.style.transition = 'all 0.3s ease';
                
                label.addEventListener('mouseenter', function() {
                    this.style.backgroundColor = '#d4e6ff';
                    this.style.transform = 'translateY(-3px)';
                    this.style.boxShadow = '0 5px 15px rgba(0,0,0,0.1)';
                });
                
                label.addEventListener('mouseleave', function() {
                    if (!radio.checked) {
                        this.style.backgroundColor = '#f0f8ff';
                    }
                    this.style.transform = '';
                    this.style.boxShadow = '';
                });
                
                radio.addEventListener('change', function() {
                    // Remove o destaque de todos os labels
                    provinciaRadios.forEach(r => {
                        const lbl = document.querySelector(`label[for="${r.id}"]`);
                        lbl.style.backgroundColor = '#f0f8ff';
                    });
                    
                    // Destaca o label selecionado
                    if (this.checked) {
                        label.style.backgroundColor = '#1e90ff';
                        label.style.color = 'white';
                    }
                });
            });
        });
    </script>
</body>
</html>