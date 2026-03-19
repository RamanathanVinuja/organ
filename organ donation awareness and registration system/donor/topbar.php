<?php
// donor/topbar.php
?>

<div class="topbar">

<div class="topbar-title">

<h1>
<?php
if(isset($page_title)){
    echo $page_title;
}else{
    echo "Dashboard";
}
?>
</h1>

<p>
<?php
if(isset($page_sub)){
    echo $page_sub;
}else{
    echo "Donor Portal";
}
?>
</p>

</div>


<div class="topbar-right">

<?php
if($nc > 0){
?>

<a href="notifications.php" class="bell-btn">
<i class="fa fa-bell"></i>
<span class="bell-badge">
<?php echo $nc; ?>
</span>
</a>

<?php
}else{
?>

<a href="notifications.php" class="bell-btn">
<i class="fa fa-bell"></i>
</a>

<?php
}
?>

<a href="../homepage.php" class="btn btn-outline btn-sm">
<i class="fa fa-home"></i> Home
</a>

</div>

</div>

