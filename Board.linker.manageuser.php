<?php
include 'connect.php';
include 'functions.in.php';
include 'crud.php';

?>

<link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">

<style>
    .formcontainer {
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        font-family: "Basier Square", sans-serif;
        max-width: 100%;
        width: 100%;
        position: fixed;
        z-index: 101;
        /* Increase to make sure it's on top */
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) scale(1.2);
        background: rgba(17, 17, 17, 0.67);
        padding: 6%;
        border-radius: 12px;
        border: 0.2px solid rgba(62, 62, 62, 0.98);
        color: white;
        box-shadow: 0px 7px 22px 12px rgba(0, 0, 0, 0.1), 11px 0px 15px -3px rgba(0, 0, 0, 0.1);
        opacity: 0;
        pointer-events: none;
        transition: all 0.4s ease-out;
    }

    /* Fix the selector: previously it was `.show .form_container` */
    .home.show .formcontainer {
        transform: translate(-50%, -50%) scale(1);
        opacity: 1;
        pointer-events: auto;
    }

    .form_close {
        position: absolute;
        top: 10px;
        right: 20px;
        color: black;
        font-size: 24px;
        /* Increase size */
        opacity: 0.9;
        cursor: pointer;
        z-index: 102;
        /* Ensure it's above other elements */
    }

    .form_close:hover {
        opacity: 1;
    }

    /*                                                                           */

    .formcontainer1 {
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        font-family: "Basier Square", sans-serif;
        max-width: 100%;
        width: 100%;
        position: fixed;
        z-index: 101;
        /* Increase to make sure it's on top */
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) scale(1.2);
        background: rgba(17, 17, 17, 0.67);
        padding: 1%;
        border-radius: 12px;
        border: 0.2px solid rgba(62, 62, 62, 0.98);
        color: white;
        box-shadow: 0px 7px 22px 12px rgba(0, 0, 0, 0.1), 11px 0px 15px -3px rgba(0, 0, 0, 0.1);
        opacity: 0;
        pointer-events: none;
        transition: all 0.4s ease-out;
    }

    /* Fix the selector: previously it was `.show .form_container` */
    .home1.show1 .formcontainer1 {
        transform: translate(-50%, -50%) scale(1);
        opacity: 1;
        pointer-events: auto;
    }

    .form_close1 {
        position: absolute;
        top: 10px;
        right: 20px;
        color: white;
        font-size: 24px;
        /* Increase size */
        opacity: 0.9;
        cursor: pointer;
        z-index: 102;
        /* Ensure it's above other elements */
    }

    .form_close:hover {
        opacity: 1;
    }
</style>


<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- Boxicons -->
<link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
<!-- My CSS -->
<link rel="stylesheet" href="All.Styles/AdminStyle.css">
<link rel="stylesheet" href="All.Styles/adduser.css">
<link rel="icon" href="Logo/bh logo.png" />


<!-- Tailwind CSS CDN -->
<script src="https://cdn.tailwindcss.com"></script>


<div class="home">

    <div class="formcontainer">

        <div class="addUser">

            <form method="POST" class="f1">
                <i class="uil uil-times form_close"> </i><br>
                <input class="input-user" type="text" name="username" placeholder="UserName" required />
                <input class="input-user" type="text" name="fname" placeholder="First Name" required />
                <input class="input-user" type="text" name="lname" placeholder="Last Name" required />
                <input class="input-user" type="email" name="email" placeholder="Email" required />
                <input class="input-user" type="password" name="password" placeholder="Password" required />
                <hr>

                <div class="radio-input">
                    <label>
                        <input type="radio" name="value-radio" value="Renter" />
                        <span>Renter</span>
                    </label>
                    <label>
                        <input type="radio" name="value-radio" value="Property Owner" />
                        <span>Property Owner</span>
                    </label>
                    <div class="selection"></div>

                </div><span id="radio_input_error" style="color: rgb(220, 0, 0); display: none;" class="error-message"></span>

                <button type="submit" name="create">Add User</button>
            </form>
        </div>


    </div>

</div>


<div class="head-title ">
    <div class="left">
        <h1>Manage Users</h1>
        <!--Welcome User--->

    </div>
    <div class="box1">

<a class="a3" href="#" id="formOpen">Add User</a>

</div>

    <div class="p-2 w-full">
  

    <div class="overflow-x-auto w-full bg-white shadow rounded-lg">
        <table class="w-full min-w-full divide-y divide-gray-200 text-sm text-left">
            <thead class="bg-gray-100 text-gray-700 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Full Name</th>
                    <th class="px-4 py-3">Username</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Role Type</th>
                    <th class="px-4 py-3">Account Role</th>
                    <th class="px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
               
           
                <?php foreach ($users as $user): ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-4 py-3 font-medium text-gray-800">
                            <?php echo htmlspecialchars($user['fname'] . ' ' . $user['lname']); ?>
                        </td>
                        <td class="px-4 py-3 text-gray-700">
                            <?php echo htmlspecialchars($user['username']); ?>
                        </td>
                        <td class="px-4 py-3 text-gray-700">
                            <?php echo htmlspecialchars($user['email']); ?>
                        </td>
                        <td class="px-4 py-3 text-gray-700">
                            <?php echo htmlspecialchars($user['property_type']); ?>
                        </td>
                        <td class="px-4 py-3">
                            <?php if ($user['usertype'] === 'ADMIN'): ?>
                                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-semibold text-purple-700 bg-purple-100">
                                    ADMIN
                                </span>
                            <?php else: ?>
                                <span class="text-gray-600">
                                    <?php echo htmlspecialchars($user['usertype']); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 space-x-2">
                            <a href="edit.php?UserID=<?php echo $user['UserID']; ?>"
                               class="inline-block text-sm font-medium text-white bg-green-500 hover:bg-green-600 px-3 py-1 rounded transition">
                               Edit
                            </a>
                            <a href="#" data-id="<?php echo $user['UserID']; ?>"
                               class="inline-block text-sm font-medium text-white bg-red-500 hover:bg-red-600 px-3 py-1 rounded transition delete-link">
                               Delete
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            


            </tbody>
        </table>
    </div>
</div>






</div>

<!-- DELETE CONFIRMATION MODAL -->
<div id="deleteModal" class="fixed inset-0 z-50 hidden bg-black bg-opacity-40 flex items-center justify-center transition-opacity duration-300 ease-out">
  <div id="modalBox" class="bg-white p-6 rounded-lg shadow-xl w-full max-w-sm transform scale-95 opacity-0 transition-all duration-300 ease-out">
    <h2 class="text-lg font-semibold mb-4 text-gray-800">Confirm Deletion</h2>
    <p class="text-sm text-gray-600 mb-6">Are you sure you want to delete this user?</p>
    <div class="flex justify-end space-x-3">
      <button id="cancelDelete" class="px-4 py-2 bg-gray-300 text-gray-800 rounded hover:bg-gray-400">Cancel</button>
      <button id="confirmDelete" class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600">Delete</button>
    </div>
  </div>
</div>