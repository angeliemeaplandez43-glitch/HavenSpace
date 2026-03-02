<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="All.Styles/Fp.css">
</head>
<body>

    <?php include("Header2.html"); ?>

    <form id="resetForm" class="form" method="POST">
        

        <p class="form-title">Send Password Link</p>
        <div id="notifications" class="notifications" "> </div>

        <div class="input-container">
            <input type="email" id="emailInput" placeholder="Enter email" >
        </div>

        <button type="submit" class="submit">Get My Link</button>
    </form>

    <script src="javascript/FP.js"></script>

</body>
</html>
