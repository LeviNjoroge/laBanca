<?php /* navigation bar; include it at the top of <body>, with the signed-in user in $user */ ?>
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
            <a href="./profile.php" id="nav-profile"><img src="<?php echo e(profile_picture($user)) ?>" alt="" id="img_profile_pic"> <?php echo e($user["username"]) ?> </a>
            <a href="./index.php" class="nav-links">Home</a>
            <a href="./transactions.php" class="nav-links">Money Transactions</a>
            <a href="./contact.php" class="nav-links">Contact Us</a>
            <a href="./profile.php" class="nav-links">Profile</a>
        </nav>
    </header>
