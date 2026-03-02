<?php
session_start();
include("connect.php");

if (!isset($_SESSION['user_id'])) {
  header("location:index.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Create Listing | HavenSpace</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen">

  
  <?php include("property.session.msg.php"); ?>


  <main class="pt-24 pb-16 flex items-center justify-center p-6">
    <div class="max-w-2xl w-full bg-white rounded-2xl shadow-md p-6 space-y-6">
      <h2 class="text-2xl font-bold">Create a Boarding House Listing</h2>

      <form id="UploadPostForm" action="UploadDb.php" method="POST" enctype="multipart/form-data" class="space-y-4">
        <!-- Title -->
        <div>
          <label class="block text-sm font-medium mb-1">Title</label>
          <input type="text" id="roomName" name="roomName" class="w-full border rounded-lg p-2" placeholder="Boarding House Name..." required />
        </div>

        <!-- Description -->
        <div>
          <label class="block text-sm font-medium mb-1">Description</label>
          <textarea id="roomDescription" name="roomDescription" rows="4" class="w-full border rounded-lg p-2" placeholder="Describe the place, Rules, Land Mark and more..." required></textarea>
        </div>

        <!-- rules -->
        <div>
          <label class="block text-sm font-medium mb-1">Rules</label>
          <textarea id="rules" name="rules" rows="4" class="w-full border rounded-lg p-2" placeholder="Boarding house rules..." required></textarea>
        </div>

        <!-- Price -->
        <div>
          <label class="block text-sm font-medium mb-1">Monthly Price (₱)</label>
          <input type="number" id="roomPrice" name="roomPrice" class="w-full border rounded-lg p-2" required />
        </div>

        <!-- Contact -->
        <div>
          <label class="block text-sm font-medium mb-1">Contact</label>
          <input type="number" id="number" name="number" class="w-full border rounded-lg p-2" placeholder="Phone Number" required />
        </div>

        <!-- Availability -->
        <div>
          <label class="block text-sm font-medium mb-1">Availability</label>
          <select id="Availability" name="Availability" class="w-full border rounded-lg p-2" required>
            <option>Available</option>
            <option>Occupied</option>
            <option>Few Slots Left</option>
          </select>
        </div>


        <!-- Nearby Landmark -->
        <div>
          <label class="block text-sm font-medium mb-1">Nearby Landmark</label>
          <input type="text" id="Near_landmark" name="Near_landmark" class="w-full border rounded-lg p-2" placeholder="e.g. Near Giasano Mall, beside NWSSU University" required />
        </div>

        <!-- Max Occupants -->
        <div>
          <label class="block text-sm font-medium mb-1">Maximum Occupants</label>
          <input type="number" id="maxOccupants" name="maxOccupants" class="w-full border rounded-lg p-2" min="1" required />
        </div>

        <!-- Gender Preference -->
        <div>
          <label class="block text-sm font-medium mb-1">Gender Preference</label>
          <select id="genderPreference" name="genderPreference" class="w-full border rounded-lg p-2" required>
            <option value="Any">Any</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
          </select>
        </div>

        <!-- Bathroom Type -->
        <div>
          <label class="block text-sm font-medium mb-1">Bathroom Type</label>
          <select id="bathroomType" name="bathroomType" class="w-full border rounded-lg p-2" required>
            <option value="Shared">Shared</option>
            <option value="Private">Private</option>
            <option value="Inside Room">Inside Room</option>
          </select>
        </div>


        <div class="mb-4">
          <label class="block text-sm font-medium mb-1"> Amenities Provided:</label>
          <div class="grid grid-cols-2 gap-2 text-sm text-gray-800">
            <label class="flex items-center">
              <input type="checkbox" name="amenities[]" value="Wi-Fi" class="mr-2">
               Wi-Fi
            </label>
            <label class="flex items-center">
              <input type="checkbox" name="amenities[]" value="Electricity Included" class="mr-2">
              Electricity Included
            </label>
            <label class="flex items-center">
              <input type="checkbox" name="amenities[]" value="Water & Drinking Water Included" class="mr-2">
              Water & Drinking Water Included
            </label>
            <label class="flex items-center">
              <input type="checkbox" name="amenities[]" value="Shared Kitchen" class="mr-2">
               Shared Kitchen
            </label>
            <label class="flex items-center">
              <input type="checkbox" name="amenities[]" value="Laundry Area" class="mr-2">
               Laundry Area
            </label>
            <label class="flex items-center">
              <input type="checkbox" name="amenities[]" value="Bed Frame Included" class="mr-2">
               Bed Frame Included
            </label>
            <label class="flex items-center">
              <input type="checkbox" name="amenities[]" value="Study Table" class="mr-2">
               Study Table
            </label>
            <label class="flex items-center">
              <input type="checkbox" name="amenities[]" value="Secure Gate" class="mr-2">
               Secure Gate
            </label>
          </div>
        </div>


        <!-- Location -->
        <div>
          <label class="block text-sm font-medium mb-1">Location</label>
          <input type="text" id="roomLocation" name="roomLocation" class="w-full border rounded-lg p-2" required />
        </div>


        <!-- Image Upload -->
        <div>
          <label class="block text-sm font-medium mb-2">Upload Images</label>
          <input type="file" name="images[]" id="image-upload" multiple accept="image/*" class="w-full border p-2 rounded-lg" />
          <div id="preview" class="grid grid-cols-3 gap-3 mt-3"></div>
        </div>

        <!-- Submit -->
        <div>
          <button type="submit" class="w-full bg-violet-600 hover:bg-violet-700 text-white p-3 rounded-xl font-semibold">
            Submit Listing
          </button>
        </div>
      </form>
    </div>
  </main>

  <script src="javascript/uploadjs.js"></script>



</body>

</html>