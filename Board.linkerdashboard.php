<?php
	Session_Start();
include 'connect.php';


$user_id = $_SESSION['user_id'];

//total users
$sql = "SELECT COUNT(*) AS total_users FROM users WHERE property_type = 'renter'";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$total_renter = $row['total_users'];

$sql = "SELECT COUNT(*) AS total_propertyowner FROM users WHERE property_type = 'PropertyOwner'";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$total_propertyowner = $row['total_propertyowner'];

$sql = "SELECT COUNT(*) AS total_users FROM users WHERE usertype = 'user'";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$total_users = $row['total_users'];

//total post

$sql = "SELECT COUNT(*) AS total_posts FROM posttable";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$total_posts = $row['total_posts'];

// Handle search query
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchSql = "";

if (!empty($search)) {
	$search = mysqli_real_escape_string($conn, $search);

	if (is_numeric($search)) {
		$searchSql = "WHERE posttable.price <= $search";
	} else {
		$searchSql = "WHERE posttable.title LIKE '%$search%' 
					OR posttable.price LIKE '%$search%' 
					OR posttable.roomLocation LIKE '%$search%'";
	}
}



//Admin pfp
$sql2 = "SELECT photo_path  FROM users WHERE UserID = $user_id";
$resultprofile = mysqli_query($conn, $sql2);

if ($resultprofile && mysqli_num_rows($resultprofile) > 0) {
	$userData = mysqli_fetch_assoc($resultprofile);
}


$sql1 = "SELECT 
			posttable.post_id, 
			posttable.title,
			posttable.Max_occupants, 
			posttable.description,
			posttable.Near_landmark, 
			posttable.price, 
			posttable.roomLocation, 
			posttable.availability, 
			postimage.image_path,
			users.fname,
			users.lname
		FROM posttable
		LEFT JOIN postimage ON posttable.post_id = postimage.post_id
		LEFT JOIN users ON posttable.post_id = users.UserID
		$searchSql
		ORDER BY posttable.post_id DESC";


$result = mysqli_query($conn, $sql1);
$posts = [];

while ($row = mysqli_fetch_assoc($result)) {
	$post_id = $row['post_id'];

	if (!isset($posts[$post_id])) {
		$posts[$post_id] = [
			'posted_by' => $row['fname'] . ' ' . $row['lname'],
			'title' => $row['title'],
			'post_id' => $post_id,
			'roomLocation' => $row['roomLocation'],
			'availability' => $row['availability'],
			'price' => $row['price'],
			'Max_occupants' => $row['Max_occupants'],
			'description' => $row['description'],
			'Near_landmark' => $row['Near_landmark'],
			'images' => []
		];
	}

	if (!empty($row['image_path'])) {
		$posts[$post_id]['images'][] = $row['image_path'];
	}
}



?>

<div class="head-title">
	<div class="left">
		<h1>Dashboard</h1>
		<!--Welcome User--->
	</div>

</div>

<ul class="box-info">
	<li>
		<i class='bx bxs-bed'></i>



		<span class="text">
			<h3><?php echo $total_posts; ?></h3>
			<p>Total Post</p>
		</span>
	</li>
	<li>
		<i class='bx bxs-group'></i>
		<span class="text">
			<h3><?php echo $total_renter; ?></h3>
			<p>Total Renters
				<p />
		</span>
	</li>
	<li>
		<i class='bx bxs-group'></i>
		<span class="text">
			<h3><?php echo $total_propertyowner ?></h3>
			<p>Total Property Owner</p>
		</span>
	</li>
	<li class="flex items-center space-x-4 p-4 bg-white rounded-lg shadow">
		<i class='bx bxs-group text-3xl text-purple-600'></i>
		<span class="text">
			<h3 class="text-lg font-bold"><?php echo $total_users ?></h3>
			<p class="text-sm text-gray-500">Total Users</p>
		</span>
	</li>


</ul>


<div class="table-data">
	<div class="order">
		<div class="head">
			<h3>Recent Post</h3>
			
			


		</div>


		<!--- Boardlinker Post --->
		<?php foreach ($posts as $post): ?>
			<div class="w-full max-w-4xl mx-auto bg-white shadow-md rounded-lg overflow-hidden my-6 transition-all hover:shadow-lg border border-gray-200">
				<div class="flex flex-col md:flex-row h-full">
					<?php if (!empty($post['images'])): ?>
						<div class="md:w-2/5 w-full h-64 flex-shrink-0">
							<img src="<?php echo htmlspecialchars($post['images'][0]); ?>"
								class="w-full h-full object-cover"
								alt="<?php echo htmlspecialchars($post['title']); ?>">
						</div>
					<?php endif; ?>

					<div class="p-6 flex flex-col flex-1">
						<div class="mb-2">
							<h2 class="text-xl font-semibold text-gray-800">
								<?php echo htmlspecialchars($post['title']); ?>
							</h2>
							<div class="flex items-center text-sm text-gray-500 mt-1">
								<i class="fa-solid fa-location-dot mr-1 text-violet-600"></i>
								<span><?php echo htmlspecialchars($post['roomLocation']); ?></span>
							</div>
						</div>

						<p class="text-gray-600 text-sm line-clamp-3 mb-3">
							<?php echo htmlspecialchars(trim(html_entity_decode($post['description']))); ?>
						</p>

						<div class="flex flex-wrap gap-2 text-xs mb-3">
							<span class="bg-gray-100 px-2 py-1 rounded-full flex items-center">
								<i class="fa-solid fa-check mr-1 text-violet-600 text-xs"></i>
								<?php echo htmlspecialchars($post['availability']); ?>
							</span>
							<span class="bg-gray-100 px-2 py-1 rounded-full flex items-center">
								<i class="fa-solid fa-users mr-1 text-violet-600 text-xs"></i>
								Max Occupants : <?php echo htmlspecialchars($post['Max_occupants']); ?>
							</span>
							<span class="bg-gray-100 px-2 py-1 rounded-full flex items-center">
								<i class="fa-solid fa-map-marker-alt mr-1 text-violet-600 text-xs"></i>
								<?php echo "Land Mark : " . htmlspecialchars($post['Near_landmark']); ?>
							</span>
						</div>

						<div class="mt-auto pt-3 border-t border-gray-100">
							<div class="flex items-center justify-between">
								<div>
									<span class="text-xs text-gray-500">Monthly Rate</span>
									<div class="text-lg font-bold text-violet-700">
										₱<?php echo number_format(htmlspecialchars($post['price']), 2); ?>
									</div>
								</div>
								<a href="post-details.php?id=<?php echo $post['post_id']; ?>"
									class="bg-violet-600 hover:bg-violet-700 text-white px-3 py-1.5 rounded-md text-xs transition">
									View Details
								</a>

								<!-- Delete Button -->
								<form action="php/deletepost.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this post?');">
									<input type="hidden" name="post_id" value="<?php echo $post['post_id']; ?>">
									<button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 rounded-md text-xs transition">
										Delete
									</button>
								</form>
							</div>
						</div>
					</div>
				</div>
			</div>
		<?php endforeach; ?>




	</div>
	<div class="todo">
		<div class="head">
			<h3>Todos</h3>
			<i class='bx bx-plus' id="add-btn"></i>
			<i class='bx bx-filter' id="filter-btn"></i>
		</div>

		<input type="text" id="todo-input" placeholder="Add a new todo..." style="display: none;" />

		<ul class="todo-list" id="todo-list">
			<li class="completed">
				<p>Todo List</p>
				<i class='bx bx-dots-vertical-rounded delete-btn'></i>
			</li>
			<li class="not-completed">
				<p>Another Task</p>
				<i class='bx bx-dots-vertical-rounded delete-btn'></i>
			</li>
		</ul>

	</div>