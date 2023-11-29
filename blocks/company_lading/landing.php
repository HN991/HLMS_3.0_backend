<?php
require('../../config.php');
//require('gear.php');
require_login();
$PAGE->set_context(context_system::instance());
global $DB, $USER;
$delete          = optional_param('delete', 0, PARAM_INT);
$confirm         = optional_param('confirm', "0", PARAM_RAW);
$returnurl 		 = new moodle_url('/blocks/block_company/landing.php', array());
$pagetitle		= 'Landing Page';
$PAGE->set_title($pagetitle);
echo $OUTPUT->header();
$userId = $USER->id;

$company_details = $DB->get_record_sql('SELECT * FROM {company_users} WHERE userid = ?',array($USER->id));
$landing_details = $DB->get_record_sql('SELECT * FROM {company_landing_page} WHERE company_id = ?',array($company_details->companyid));
if($landing_details){
// /print_r($landing_details);
/*$image = $DB->get_records_sql("SELECT * FROM {files} WHERE contextid= 1 AND component='landingpage' AND itemid=? AND filesize > 0", array($landing_details->id));
$landingimages = array();
foreach ($image as $img) {
	echo $img->filearea;
	$landingimages[$img->filearea] =  $CFG->wwwroot.'/blocks/company_lading/file.php?id='.$img->pathnamehash;
}
echo "<pre>";
print_r($landingimages);
echo "</pre>";*/

function getcourse_image($courseid) {
    global $DB, $CFG;
    $imageurl= "https://images.unsplash.com/photo-1447752875215-b2761acb3c5d?ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&ixlib=rb-1.2.1&auto=format&fit=crop&w=1050&q=80";
    require_once($CFG->dirroot. '/course/classes/list_element.php');
    $course = $DB->get_record('course', array('id' => $courseid));
    $course = new core_course_list_element($course);
    foreach ($course->get_course_overviewfiles() as $file) {
        $isimage = $file->is_valid_image();
        $imageurl = file_encode_url("$CFG->wwwroot/pluginfile.php", '/'. $file->get_contextid(). '/'. $file->get_component(). '/'. $file->get_filearea(). $file->get_filepath(). $file->get_filename(), !$isimage);
        return $imageurl;
    }
    return $imageurl;
}
?>


<style>
	#page-header{
		display: none;
	}
	#page.drawers .main-inner {
		max-width: 100% !important;
		padding: 0px !important;
	}

	#region-main,
	#page.drawers div[role="main"],
	#page {
		padding: 0px !important;
	}

	#about-us.about-section {
		margin: 200px 0px;
	}

	#custom-corousel.carousel {
		width: 100%;
		height: 700px;
		border-radius: 3px;
		overflow: hidden;
		position: relative;
	}

	#custom-corousel.carousel:hover .controls {
		opacity: 1;
	}

	#custom-corousel.carousel .controls {
		opacity: 0;
		display: flex;
		position: absolute;
		top: 50%;
		left: 0;
		justify-content: space-between;
		width: 100%;
		z-index: 99999;
		transition: all ease 0.5s;
	}
	#custom-corousel.carousel .controls .control {
		margin: 0 5px;
		display: flex;
		align-items: center;
		justify-content: center;
		height: 40px;
		width: 40px;
		border-radius: 50%;
		background-color: rgba(255, 255, 255, 0.7);
		opacity: 0.5;
		transition: ease 0.3s;
		cursor: pointer;
	}
	#custom-corousel.carousel .controls .control:hover {
		opacity: 1;
	}
	#custom-corousel.carousel .slides {
		position: absolute;
		top: 50%;
		left: 0;
		transform: translateY(-50%);
		display: flex;
		width: 100%;
		height: 100%;
		transition: 1s ease-in-out all;
	}
	#custom-corousel.carousel .slides .slide {
		min-width: 100%;
		height: auto;
	}
	/* About US */

	#about-us .sec-title {
		position: relative;
		z-index: 1;
		margin-bottom: 60px;
	}

	#about-us .sec-title .title {
		position: relative;
		display: block;
		font-size: 18px;
		line-height: 24px;
		color: #ff2222;
		font-weight: 500;
		margin-bottom: 15px;
	}

	#about-us .sec-title h2 {
		position: relative;
		display: block;
		font-size: 40px;
		line-height: 1.28em;
		color: #222222;
		font-weight: 600;
		padding-bottom: 18px;
	}

	#about-us .sec-title h2:before {
		position: absolute;
		content: '';
		left: 0px;
		bottom: 0px;
		width: 50px;
		height: 3px;
		background-color: #d1d2d6;
	}

	#about-us .sec-title .text {
		position: relative;
		font-size: 16px;
		line-height: 26px;
		color: #848484;
		font-weight: 400;
		margin-top: 35px;
	}

	#about-us .sec-title.light h2 {
		color: #ffffff;
	}

	#about-us .sec-title.text-center h2:before {
		left: 50%;
		margin-left: -25px;
	}

	#about-us .list-style-one {
		position: relative;
	}

	#about-us .list-style-one li {
		position: relative;
		font-size: 16px;
		line-height: 26px;
		color: #222222;
		font-weight: 400;
		margin-bottom: 12px;
	}

	#about-us .list-style-one li a:hover {
		color: #44bce2;
	}

	#about-us .btn-style-one {
		position: relative;
		display: inline-block;
		font-size: 17px;
		line-height: 30px;
		color: #ffffff;
		padding: 10px 30px;
		font-weight: 600;
		overflow: hidden;
		letter-spacing: 0.02em;
		background-color: #f98012;
	}

	#about-us .btn-style-one:hover {
		background-color: #1b1b1b;
		color: #ffffff;
	}

	#about-us .about-section {
		position: relative;
		padding: 120px 0 70px;
	}

	#about-us.about-section .sec-title {
		margin-bottom: 45px;
	}

	#about-us.about-section .content-column {
		position: relative;
		margin-bottom: 50px;
	}

	#about-us.about-section .content-column .inner-column {
		position: relative;
		padding-left: 30px;
	}

	#about-us.about-section .text {
		margin-bottom: 40px;
		font-size: 16px;
		line-height: 26px;
		color: #848484;
		font-weight: 400;
	}

	#about-us.about-section .list-style-one {
		margin-bottom: 45px;
	}

	#about-us.about-section .btn-box {
		position: relative;
	}

	#about-us.about-section .btn-box a {
		padding: 15px 50px;
	}

	#about-us.about-section .image-column {
		position: relative;
	}

	#about-us.about-section .image-column .text-layer {
		position: absolute;
		right: -110px;
		top: 50%;
		font-size: 325px;
		line-height: 1em;
		color: #ffffff;
		margin-top: -175px;
		font-weight: 500;
	}

	#about-us.about-section .image-column .inner-column {
		position: relative;
		padding-left: 120px;
		padding-bottom: 125px;
	}

	#about-us.about-section .image-column .image-1 {
		position: relative;
	}

	#about-us.about-section .image-column .image-2 {
		position: absolute;
		left: 0;
		bottom: 0;
	}

	#about-us.about-section .image-column .image-2 img,
	#about-us.about-section .image-column .image-1 img {
		box-shadow: 0 30px 50px rgba(8, 13, 62, .15);
	}

	#about-us.about-section .image-column .video-link {
		position: absolute;
		left: 70px;
		top: 170px;
	}

	#about-us.about-section .image-column .video-link .link {
		position: relative;
		display: block;
		font-size: 22px;
		color: #191e34;
		font-weight: 400;
		text-align: center;
		height: 100px;
		width: 100px;
		line-height: 100px;
		background-color: #ffffff;
		border-radius: 50%;
		box-shadow: 0 30px 50px rgba(8, 13, 62, .15);
		-webkit-transition: all 300ms ease;
		-moz-transition: all 300ms ease;
		-ms-transition: all 300ms ease;
		-o-transition: all 300ms ease;
		transition: all 300ms ease;
	}

	.about-section .image-column .video-link .link:hover {
		background-color: #191e34;
		color: #fff;
	}

	/* Course Cards */

	.course-card-wrapper {
		margin-bottom: 100px;
	}

	.course-card-wrapper .card {
		background-color: #fff;
		position: relative;
		border-radius: 10px;
		box-shadow: 2px 5px 10px rgba(0, 0, 0, 0.3);
		padding-top: 200px;
	}

	.course-card-wrapper .card img {
		width: 90%;
		height: 250px;
		object-fit: cover;
		position: absolute;
		top: -50px;
		border-radius: 10px;
		left: 50%;
		transform: translateX(-50%);
	}

	.course-card-wrapper .card-body {
		padding: 20px;
	}

	.course-card-wrapper .card-body .card-title {
		font-size: 24px;
		font-weight: 500;
		text-align: center;
		margin-bottom: 20px;
	}

	.course-card-wrapper .card-body .card-text {
		font-size: 16px;
		line-height: 1.8;
		text-align: center;
		margin-bottom: 30px;
	}

	.course-card-wrapper .card-body .btn {
		width: 100%;
		display: block;
		height: 50px;
		line-height: 50px;
		text-align: center;
		background-color: #f98012;
		color: #fff;
		text-decoration: none;
		font-size: 20px;
		transition: 0.4s ease;
		display: flex;
		align-items: center;
		justify-content: center;
	}

	.course-card-wrapper .card-body .btn:hover {
		background-color: #1b1b1b;
		color: #fff;
	}

	#about-us.about-section .lightbox-image img {
		width: 100%;
		height: auto;
	}



	@media screen and (max-width:768px) {
		section {
			padding: 0px;
			margin: 100px 0px;
		}

		#about-us.about-section .image-column .inner-column {
			padding-bottom: 0px;
			padding-left: 0px;
		}


		#about-us.about-section .image-column .image-2 {
			position: absolute;
			left: -30px;
			bottom: -80px;
			width: 150px;
		}

		#about-us.about-section .content-column {
			margin-top: 100px;
		}

		#custom-corousel.carousel {
			height: 250px;
		}
	}
</style>

<section>
	<div class="carousel" id="custom-corousel">
		<div class="slides">
			<?php 
			$sliderimage = $DB->get_records_sql("SELECT * FROM {files} WHERE contextid= 1 AND component='landingpage' AND itemid=? AND filesize > 0 AND filearea = ?", array($landing_details->id,'sliderimages'));
			foreach ($sliderimage as $slimages) {
				echo '<img src="'.$CFG->wwwroot.'/blocks/company_lading/file.php?id='.$slimages->pathnamehash.'" alt="slide image" class="slide">';
			}
			?>
		</div>
		<div class="controls">
			<div class="control prev-slide">&#9668;</div>
			<div class="control next-slide">&#9658;</div>
		</div>
	</div>
</section>



<div class="container">
	<section class="about-section" id="about-us">
		<div>
			<div class="row">
				<div class="content-column col-lg-6 col-md-12 col-sm-12 order-2">
					<div class="inner-column">
						<div class="sec-title">
							<span class="title">About Us</span>
							<h2><?php echo $landing_details->abouttitle; ?></h2>
						</div>
						<div class="text"><?php echo $landing_details->abouttext; ?> </div>		

					</div>
				</div>

				<!-- Image Column -->


				<div class="image-column col-lg-6 col-md-12 col-sm-12">
					<div class="inner-column wow fadeInLeft">
						<?php 
						$sliderimage = $DB->get_records_sql("SELECT * FROM {files} WHERE contextid= 1 AND component='landingpage' AND itemid=? AND filesize > 0 AND filearea = ?", array($landing_details->id,'aboutimage'));
						$i=1;
						foreach ($sliderimage as $slimages) {
							echo '<figure class="image-'.$i.'"><a href="#" class="lightbox-image" data-fancybox="images"><img src="'.$CFG->wwwroot.'/blocks/company_lading/file.php?id='.$slimages->pathnamehash.'" alt=""></a></figure>';
						$i++;
						}
						?>
						
					</div>
				</div>
			</div>
		</div>
	</section>


	<section>
		<div class="row">
			<div class="col-12 mb-5">
				<h1 class="mb-5">Our Courses</h1>
			</div>
			<?php 
			$getcompanycourse = $DB->get_records_sql("SELECT c.* FROM {company_course} as cc INNER JOIN {course} as c ON c.id = cc.courseid WHERE cc.companyid= ?", array($company_details->companyid));
			foreach ($getcompanycourse as $coursedetail) {
				if (getcourse_image($coursedetail->id) != "0") {
					// end function
				echo '<div class="col-12 col-lg-4">
						<div class="course-card-wrapper">
							<div class="card">';
		                        $courseurl = $CFG->wwwroot . '/course/view.php?id=' . $coursedetail->id;
		                       // echo '<a href="' . $courseurl . '" class="img-rounded" width="100%">';
		                       // echo getcourse_image($coursedetail->id);
		                        //echo '</a>';
							echo '<img src="'.getcourse_image($coursedetail->id).'" alt="First Image">
								<div class="card-body">
									<h2 class="card-title">'.$coursedetail->fullname.'</h2>
									<p class="card-text">'.$coursedetail->summary.'</p>
									<a href="' . $courseurl . '" class="btn">Explore</a>
								</div>
							</div>
						</div>
					</div>';
		        }
			}

			?>
			
		</div>
	</section>
</div>

<script>
	const delay = 3000; //ms

	const slides = document.querySelector(".slides");
	const slidesCount = slides.childElementCount;
	const maxLeft = (slidesCount - 1) * 100 * -1;

	let current = 0;

	function changeSlide(next = true) {
		if (next) {
			current += current > maxLeft ? -100 : current * -1;
		} else {
			current = current < 0 ? current + 100 : maxLeft;
		}

		slides.style.left = current + "%";
	}

	let autoChange = setInterval(changeSlide, delay);
	const restart = function() {
		clearInterval(autoChange);
		autoChange = setInterval(changeSlide, delay);
	};

	// Controls
	document.querySelector(".next-slide").addEventListener("click", function() {
		changeSlide();
		restart();
	});

	document.querySelector(".prev-slide").addEventListener("click", function() {
		changeSlide(false);
		restart();
	});
</script>


<?php 





echo $OUTPUT->footer();

}else{
	redirect($CFG->wwwroot). "/my"; 
} ?>
