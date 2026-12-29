<?php /* admin navigation bar; include it at the top of <body>, with the signed-in admin in $user */ ?>
    <style>
        body{
            margin: 0;
            padding: 0;
        }
        header{
            background-color: rgba(204, 203, 203, 1);
            border-bottom: 1px solid gray;
        }
        nav{
            padding: 5px;
            top: 0px;
        }

        .nav-links{
            vertical-align: middle;
            top: 0px;
            margin-right: 5%;
            color: rgb(43, 43, 43);
            text-decoration: none;
            font-weight: bold;
            text-transform: uppercase;
        }

        .nav-links:active{
            border-bottom: 1px solid black;
            color:rgb(145, 145, 145)
        }

        .nav-links:hover{
            border-bottom: 1px solid black;
        }

        #img_profile_pic {
            height: 60px;
            border-radius: 50%;
            vertical-align: middle;
            margin-right: 5px;
            
        }


        #nav-profile{
            margin-right: 12%;
            color: rgba(94, 93, 93, 1);
            text-decoration: none;
            font-weight: bold;
        }
    </style>
    <header>
        <nav>
            <a href="admin_profile.php" id="nav-profile"><img src="<?php echo e(profile_picture($user)) ?>" alt="" id="img_profile_pic"> <?php echo e($user["username"]) ?> </a>
            <a href="admin.php" class="nav-links">Home</a>
            <a href="admin_users.php" class="nav-links">Users</a>
            <a href="admin_transactions.php" class="nav-links">Money Transactions</a>
            <a href="admin_reviews.php" class="nav-links">Reviews</a>
            <a href="admin_profile.php" class="nav-links">Profile</a>
        </nav>
    </header>
