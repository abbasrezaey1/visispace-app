<!DOCTYPE html>
<html>
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>VisiSpace</title>
    <link href="css/style.css" rel="stylesheet">

<meta name="generator" content="visi.space">
<meta name="version" content="<?=$version;?>">

<style type="text/css">



#error {
	color:red;
	font-weight:bold;
}


#footer {
	text-align:center;
	font-size:10px;
	margin-top:35px;
	clear:both;
}
</style>

</head>

<body>



	<?php if(isset($error_msg)){ ?>
	
	<div id="error">
		<p><?php echo strip_tags($error_msg); ?></p>
	</div>
	
	<?php } ?>


    <div class="search-container">
        <img src="img/logo.svg" alt="VisiSpace Logo" style="max-width: 242px;margin-bottom:20px">
        	<form action="index.php" method="post" style="margin-bottom:0;">
            <div class="search-box">
                <input name="url" class="search-field"  type="text"autocomplete="off" placeholder="Enter your website URL">
                <div class="bar-left bg"></div>
                <input type="submit" id="animateButton" value="next" class="btn"></input>
            </div>
        </form>
   </div>
   <div style="margin-top:7px; font-size:12px; color:rgb(101, 115, 255)">Send Your Website to Space</div>
   <img src="img/seo.svg" class="homepage-img">
		<script type="text/javascript">
			document.getElementsByName("url")[0].focus();
		</script>
	</div>
	

<div id="footer">
    
    
	VisiSpace <?php echo $version; 


$accessKey = getenv('IPSTACK_ACCESS_KEY') ?: ''; // set on server env, not in git
$ipAddress = $_SERVER['REMOTE_ADDR'];

// Make a request to the ipstack API (best-effort).
// If this rate-limits (429) or fails, we just skip showing location.
$apiUrl = $accessKey !== '' ? "https://api.ipstack.com/$ipAddress?access_key=$accessKey" : '';
$response = false;
$ctx = stream_context_create([
    'http' => [
        'timeout' => 2,
        'ignore_errors' => true,
        'header' => "User-Agent: VisiSpace\r\n",
    ],
    'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
    ],
]);
$response = $apiUrl !== '' ? @file_get_contents($apiUrl, false, $ctx) : false;

// Check if the request was successful
if ($response !== false) {
    $data = json_decode($response, true);

    // Check if the response contains location data
    if (isset($data['city'])) {
        
        $city = $data['city'];
        $countryFlagUnicode = $data['location']['country_flag_unicode'] ?? '';
        $postalCode = $data['zip'] ?? 'N/A';

        if ($countryFlagUnicode !== '' || $city !== '' || $postalCode !== 'N/A') {
            echo trim("$countryFlagUnicode $city $postalCode");
        }
    } else {
        // no-op
    }
} else {
    // no-op
}
	?>
	
	
</div>

    <script>
        document.getElementById("animateButton").addEventListener("click", function() {
            // Add a class to trigger the animation
            document.querySelector(".bar-left.bg").classList.add("animate-width");
        });
    </script>

</body>
</html>