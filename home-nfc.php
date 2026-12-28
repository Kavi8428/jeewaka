<?php
require_once './proxy.php';
$currentUser = verifySession();
$fullName = $currentUser['name'];
$userCode = $currentUser['user_code'];

require_once __DIR__ . '/dashboard/includes/access_control.php';
require_access('page:register');
?>


<?php

 include './connection.php';
 //This comment is for testing the git hub deployment

// Query to fetch the last serial number
$sql = "SELECT id AS serial FROM medical_session ORDER BY id DESC LIMIT 1";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    // Output data of the last serial number
    $row = $result->fetch_assoc();
    $serialNum =  $row["serial"];
    //$serialNum += ;
} else {
    echo "No records found";
}


?>






<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>REGISTRATION</title>
    <!-- Bootstrap CSS CDN -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link rel="stylesheet" href="./attributes/background.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link rel="stylesheet" href="./attributes/background.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />

<style>
   .input-with-star {
    position: relative;
}

.star-mark {
    position: absolute;
    top: 50%;
    right: 0;
    transform: translateY(-50%);
    padding: 0 5px; /* Adjust padding as needed */
    width: 10%;
    height: auto;
    cursor: pointer; /* Add cursor pointer to indicate it's clickable */
}

.special {
    color: gold; /* Change color to gold when clicked */
}


    a{
        font-weight: bold;
    }
    #allergyList {
        list-style: none;
        padding: 0;
        margin: 0;
        border: none;
        border-radius: 4px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        max-height: 250px;
        overflow-y: auto;
        position: absolute;
        width: 100%;
        z-index: 1;
        display: none;
        /* Adjust the positioning */
        bottom: 100%; /* Position the bottom of the list at the top of the input field */
        left: 0;
        background-color: #d3d3d3;
    }

    #allergyList li {
        padding: 10px;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    #allergyList li:hover {
        background-color: #f0f0f0;
    }
    
    #mediList {
        list-style: none;
        padding: 0;
        margin: 0;
        border: none;
        border-radius: 4px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        max-height: 250px;
        overflow-y: auto;
        position: absolute;
        width: 100%;
        z-index: 1;
        display: none;
        /* Adjust the positioning */
        bottom: 100%; /* Position the bottom of the list at the top of the input field */
        left: 0;
        background-color: #d3d3d3;
    }

    #mediList li {
        padding: 10px;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    #mediList li:hover {
        background-color: #f0f0f0;
    }

    .dropup-select .dropdown-toggle {
  -webkit-appearance: none; /* Remove default select arrow */
  -moz-appearance: none;
  appearance: none;
  background-color: transparent ;
  border: 1px solid dark;
  border-radius: 5px;
  padding: 10px 15px;
  width: 100px;
}

.dropup-select .dropdown-toggle:focus {
  outline: none;
  border-color: #66afe9;
  box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.dropdown-menu {
  top: 100%; /* Position above the select element */
}

.table-container {
    position: relative;
    max-height: 500px; /* Adjust the maximum height as needed */
    overflow-y: auto; /* Enable vertical scrolling when content exceeds the height */
    min-height: 220px;
}

.table-blurred {
    filter: blur(4px);
    opacity: 0.5;
    pointer-events: none;
    transition: filter 0.3s ease, opacity 0.3s ease;
}

.table-loading-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    z-index: 25;
    background: rgba(255, 255, 255, 0.45);
    backdrop-filter: blur(3px);
    border-radius: 8px;
}
.hidden-column {
    display: none;
}

.dob-hidden-column{
    display: none;
}

#hiddenTable {
            display: none;
        }

        /* CSS media query for printing */
        @media print {
            /* Show the hidden table only for printing */
            #hiddenTable {
                display: block;
                width: 100% !important;
                max-width: 100% !important;
                padding: 8px 12px !important;
                box-sizing: border-box !important;
            }

            #hideTable {
                width: 100% !important;
                table-layout: fixed;
                border-collapse: collapse;
            }

            #hideTable th,
            #hideTable td {
                padding: 4px 6px !important;
                text-align: left;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            #hideTable th:nth-child(1),  #hideTable td:nth-child(1)  { width: 9%; }  /* S */
            #hideTable th:nth-child(2),  #hideTable td:nth-child(2)  { width: 13%; } /* LV */
            #hideTable th:nth-child(3),  #hideTable td:nth-child(3)  { width: 7%; }  /* Dr */
            #hideTable th:nth-child(4),  #hideTable td:nth-child(4)  { width: 13%; } /* MP */
            #hideTable th:nth-child(5),  #hideTable td:nth-child(5)  { width: 7%; }  /* CN */
            #hideTable th:nth-child(6),  #hideTable td:nth-child(6)  { width: 7%; }  /* PN */
            #hideTable th:nth-child(7),  #hideTable td:nth-child(7)  { width: 14%; } /* NV */
            #hideTable th:nth-child(8),  #hideTable td:nth-child(8)  { width: 10%; } /* JMC */
            #hideTable th:nth-child(9),  #hideTable td:nth-child(9)  { width: 10%; } /* JD */
            #hideTable th:nth-child(10), #hideTable td:nth-child(10) { width: 10%; } /* NP */

            /* Hide everything else on the page for printing */
            body > *:not(#hiddenTable) {
                display: none !important;
            }

            /* Set up the print area to match dot matrix print sheet dimensions */
            @page {
                size: 21.59cm 27.94cm; /* Set page size to match dot matrix print sheet */
                margin: 12mm 14mm;
            }

            /* Optionally, you can adjust the font size and other styles for printing */
            body {
                font-size: 15pt;
                background-color: blue;
            }
             /* Increase font size for input fields */
            input[type="text"],
            input[type="password"],
            input[type="email"],
            input[type="number"],
            input[type="tel"],
            input[type="date"],
            input[type="time"],
            textarea {
                font-size: 13pt; /* Change the font size to your desired value */
                background: transparent;
                width: 150%;
            }

            /* Optionally, hide the title during printing */
            head {
                display: none;
            }
            label {
                font-weight:900;
                font-size: large;
                text-transform: uppercase;
                font-family: "Times New Roman", serif;
                margin-bottom: 3px;

            }
        }

        label{
            font-size: larger;
            text-transform: uppercase;
            font-weight: bolder;

        }

        input[type="text"] {
            text-transform: uppercase;}

        /* Existing patient names display in uppercase even if stored mixed-case */
        #regTable td.name {
            text-transform: uppercase;
        }

        /* Milestone bottom-right toast */
        #milestoneToast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            display: none;
            background: #1e293b;
            color: #fff;
            padding: 14px 20px;
            border-radius: 6px;
            border-left: 5px solid #f59e0b;
            max-width: 340px;
            font-size: 0.95rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }
        #milestoneToast strong { display: block; margin-bottom: 4px; font-size: 1rem; }

</style>

    <!-- Loaders & API Service Layer -->
    <link rel="stylesheet" href="assets/css/loader.css?v=1.6">
    <script src="assets/js/loader.js?v=1.6"></script>
    <script src="assets/js/api/patient.js?v=1.6"></script>
    <script src="assets/js/api/doctors.js?v=1.6"></script>
    <script src="assets/js/api/allergies.js?v=1.6"></script>
    <script src="assets/js/api/visits.js?v=1.6"></script>
    <script src="assets/js/api/auth.js?v=1.6"></script>
</head>

<body>


<div class="conatiner h-25 mt-1 " id="hiddenTable">
    <div class="row ms-1">
        <div style=" font-size: 20px; " class="col-2 text-start mt-1">
            <b><?php echo $serialNum +1 ;?>  <label id="star"> </label></b>
        </div>
        <div class="form-floating mb-1 col-3 text-start text-lg">
            <input type="text" name="hidePastMediHis"  class="form-control border-0 " id="hidePastMediHis" value=" " >
            <label  for="hidePastMediHis">P Medi His:</label>
        </div>
        <div class="form-floating mb-1 col-3 text-start text-sm">
                <input type="text" name="hideAllergies" class="form-control border-0 " id="hideAllergies" value="None" >
                <label for="hideAllergies">Allergies :</label>
        </div>
        <div class="form-floating mb-1 col-3 text-start text-sm">
                <input type="text" name="hideMediProb" class="form-control border-0 "  value=" " >
                <label for="hideMediProb">Med Prob:</label>
        </div>
    </div>
    <div class="row ms-1 mb-5">
    <div class="form-floating mb-1 col-6 text-start text-sm">
            <input type="text" name="outMedi" class="form-control border-0 " id="outMedi" value=" " >
            <label for="outMedi">Out Medicine:</label>
        </div>

         <div class="form-floating mb-1 col-6 text-start text-sm">
            <input type="text" name="inMedi" class="form-control border-0 " id="inMedi" value=" " >
            <label for="inMedi">In Medicine:</label>
        </div>   
    </div>
    <div style="position: absolute; top:17%; " >
        <div class="row"  >
            <div class="form-floating  col-12 text-center text-sm">
                <input name="hideName" type="text" class="form-control  text-sm border-0 " id="hideName" value="" >
            </div>
           <!-- <div class="form-floating col-2 text-start text-sm">
                <input type="text" name="hideSex" class="form-control bg-transparent  text-sm border-0 " id="hideSex" value="" >
            </div> -->
        </div>
        <div class="row " style="position: relative; top:-32px; ">
            <div class="form-floating col-12 text-start text-sm">
                <input type="text" name="hideBday" class="form-control  text-sm border-0 " id="hideBday" value="" >
            </div>
        </div>
        <div class="row " style="position: relative; top:-64px; ">
            <div class="form-floating col-12 text-start text-sm">
                <input type="text" name="hideAge" class="form-control  text-sm border-0" id="hideAge" value="" >
            </div>
        </div>
        
    </div>
    <div style="position:absolute; top:24%;" >
        <div class="row">
            <div class="form-floating  col-2 text-start text-sm">
                <input type="text" name="hideTel" class="form-control border-0 " id="hideTel" value="" >
            </div>
            <div class="form-floating col-3 ms-4 mt-3 text-end text-sm">
                <input type="text" name="hideNv" class="form-control border-0 " id="hideNv" value=" " >
                <label for="hideNv">&nbsp;  NEXT VISIT:</label>
            </div>
            <div class="form-floating col-2 text-end mt-3  text-sm">
                <input type="text" name="hideJmc" class="form-control border-0 " id="hideJmc" value=" " >
                <label for="hideJmc">RS:</label>
            </div>
        </div>
        <table class="table table-borderless " id="hideTable" >
            <thead>
                <tr>
                    <td>S</td>
                    <td>LV</td>
                    <td>Dr</td>
                    <td>MP</td>
                    <td>CN</td>
                    <td>PN</td>
                    <td>NV</td>
                    <td>JMC</td>
                    <td>JD</td>
                    <td>NP</td>
                </tr>
            </thead>
            <tbody>
            
            
                <!-- Repeat your table rows as needed -->
            </tbody>
        </table>
    </div>
 </div>
<nav class="navbar navbar-expand-lg navbar-light bg-info ">
  <div class="container-fluid">
    <a style="font-family: cursive ; color:purple;" class="navbar-brand" href="#">Jeewaka Medical Centre</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link text-4xl active" aria-current="page" href="home-nfc.php">PATIENT'S REGISTRATIONS (NFC)</a>
        </li>
      </ul>
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link text-sm btn btn-outline-dark " aria-current="page" href="./dashboard/index.php?page=patients">PATIENT'S LOOKUP</a>
        </li>
      </ul>

    <div>
        <div class="d-flex align-items-center">
            <img src="./src/img/nurse1.png" class="rounded-circle" width="30" height="30" alt="User image" data-toggle="modal" data-target="#myModal">
            <input style="background:transparent; border: none; " class="form-control" type="text" id="nurseName1" value="<?php echo $fullName;?>" readonly>
            <input type="text" id="nurseCode" value="<?php echo $userCode ;?>" hidden >
            
        </div>
    </div>

<!-- Bootstrap Modal -->
<div style="color: black;" class="modal" id="myModal">
  <div class="modal-dialog">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">SAMADARA PRIYADARSHANI</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body">
      <div class="row mt-3">
        <div class="col-6">
            <label>Patient Count : </label>
        </div>
        <div class="col-4">
            <input  class="input" type="number" readonly>
        </div>
    </div>
  
      </div>

      <!-- Modal Footer -->   
      <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="logout()">Logout</button>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>

    </div>
  </div>
</div>

    </div>
  </div>
</nav>

    <!-- Page Content -->
    <div id="pageContent">
        <div id="page0" class="tab-pane fade show active">

        <div class="card mt-2" style="width: 100%; height:100% ; color: black; background:#ADD8E6; font-size: small; " >
            <div class="container-fluid" > 
                
               
                <div class="row mt-1">
                    <div class=" col-7">
                        <div class=" card mt-1 container-fluid " style="width: 100%; height:100% ; color: black; border:none;" >
                            <div>
                                <div  class="row head"  >
                                    <div class="col-1">
                                            <img class="icon" src="./src/img/medical.png" alt="medical">
                                    </div>
                                    <div class="col-11">
                                            <h3 for="">SESSION DETAILS</h3>
                                    </div>
                                    
                                </div>
                               

                                <div class="row mt-2">
                                    <div class="col-2">
                                        <label class="mt-1" ><b>DOCTOR</b></label>
                                    </div>
                                    <div class="col-3">
                                    <select class="form-select form-select-m" id="doctor" aria-label=".form-select-m example">
                                        <!-- Placeholder option, you can remove or modify this as needed -->
                                        <option >select</option>
                                    </select>
                                    </div>
                                    <div class="col-3 mt-1">
                                     <input style="color : red; font-size:xx-large"   class="input font-weight-bold text-xxl-center " name="docName" id="docName" type="text" value="" readonly >
                                    </div>
                                    <div class="col-2 mt-1" hidden>
                                     <label> Patients:</label>
                                    </div>
                                    <div class="col-1 mt-1" hidden>
                                        <input class="input font-weight-bold text-xxl-center " style="width:29px" name="patientCount" id="patientCount" type="text" value="" readonly >
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12">
                                        <div class="card mt-2  " style="width: 100%; height:100% ; color: black; border: none; " >
                                            <div>
                                                <div  class="row head">
                                                    <div class="col-1">
                                                            <img class="icon" src="./src/img/past-patient-details.png" alt="">
                                                    </div>
                                                    <div class="col-11">
                                                            <h4 for="">PATIENT'S DETAILS</h4>
                                                    </div>
                                                    
                                                </div>
                                                <div class="row mt-2">
                                                    <div class="col-6">
                                                        <div class="form-floating mb-1">
                                                            <input type="text"  class="form-control " style="font-size: larger;"   placeholder="name@example.com" value="<?php echo $serialNum+1;?>" disabled >
                                                            <label for="floatingInput">SERIAL</label>
                                                        </div>
                                                    </div>
                                                    <div class="col-6">
                                                        <div class="form-floating mb-3">
                                                            <input type="time" class="form-control input-sm " id="oppointment" placeholder="name@example.com">
                                                            <label for="oppointment">OPPOINTMENT</label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-6">
                                                      <div class=" mb-3">
                                                        <div class="input-group">
                                                          <input type="text" id="dateInput" class="form-control" placeholder="YYYY-MM-DD"  >
                                                          <div class="input-group-append">
                                                            <button class="btn btn-outline-secondary" type="button" onclick="refreshDateInput()">
                                                              <i class="fas fa-sync-alt"></i>
                                                            </button>
                                                          </div>
                                                        </div>
                                                      </div>
                                                    </div>
                                                    <div class="col-6">
                                                        <div class="form-floating mb-3">
                                                                <input type="text" class="form-control" id="age" placeholder="age" disabled >
                                                                <label for="age">AGE</label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-6">
                                                        <div class="form-label mb-3">
                                                            <label for="nfc_card_id" style="color: #0ea5e9;">NFC CARD ID</label>
                                                            <div class="input-group">
                                                              <input type="text" class="form-control" id="nfc_card_id" placeholder="Scan or enter NFC ID" style="border-color: #0ea5e9;">
                                                              <div class="input-group-append">
                                                                <span class="input-group-text font-weight-bold" id="nfc-badge" style="background-color: #f8f9fa;">NEW</span>
                                                              </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-6">
                                                        <div class="form-label mb-3">
                                                            <label>VISIT COUNT</label>
                                                            <input type="text" class="form-control font-weight-bold" id="visit_count_display" placeholder="—" disabled style="background-color: #f8f9fa; font-size:1.1rem;">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                <div class="col-6">
                                                <div class="form-label mb-3">
                                                    <label for="name">NAME</label>
                                                    <div class="input-with-star">
                                                        <input type="text" class="form-control" style="font-size: larger;" id="name" placeholder="EX : M D L U KAVISHKA">
                                                        <!--<i class="fa fa-star star-mark"></i>-->
                                                    </div>
                                                </div>

                                                </div>
                                                <div class="col-6">
                                                    <div class="form-label mb-3">
                                                        <label for="tel">TEL</label>
                                                        <input type="text" class="form-control" name="tel" id="tel" placeholder="Ex : 0781234567" >
                                                    </div>
                                                </div>
                                                </div>
                                                <div class="row mb-2 ">
                                                <div class="col-2">
                                                        <label >STATUS : </label>
                                                    </div>
                                                    <div class="col-2 text-start ">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="radio" name="status" id="special" value="0">
                                                            <label class="form-check-label" for="special">
                                                                REGULAR
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-2 ">
                                                        <div class="form-check">
                                                                <input class="form-check-input" type="radio" name="status" value="1" id="n-special" checked >
                                                                <label class="form-check-label" for="n-special">
                                                                IRREGULAR
                                                                </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-2 text-end">
                                                        <label for="">GENDER : </label>
                                                    </div>
                                                    <div class="col-2 ">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="radio" name="sex" id="male" value="0" checked>
                                                            <label class="form-check-label" for="male">
                                                                MALE
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-2 ">
                                                        <div class="form-check">
                                                                <input class="form-check-input" type="radio" name="sex" value="1" id="female" >
                                                                <label class="form-check-label" for="female">
                                                                    FEMALE
                                                                </label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-6">
                                                        <div class="form-label mb-3">
                                                            <label for="allergies">ALLERGIES</label>
                                                            <select class="js-example-basic-multiple form-select" id="allergies" multiple="multiple" >
                                                            </select>                                                
                                                        </div>
                                                    </div>
                                                    <div class="col-6">
                                                        <div class="form-label mb-3">
                                                            <label>MEDI HISTORY</label>
                                                            <select class="js-example-medical-history form-select" id="medicalHistory" multiple="multiple" >
                                                            </select>   
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-1">
                                <div class="col-3">
                                    <button id="submit" class="btn btn-outline-dark ">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-download" viewBox="0 0 16 16">
                                        <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
                                        <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708l3 3z"/>
                                        </svg> SAVE
                                    </button>
                                </div>
                                <div class="col-3">
                                    <button class="btn btn-outline-dark " onclick="clearFields()">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-x" viewBox="0 0 16 16">
                                        <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z"/>
                                        </svg> CLEAR
                                    </button>
                                </div>

                                <div class="col-3">
                                    <div class="dropup-select">
                                        <select class="dropdown-toggle" id="dropdownMenuButton">
                                            <option>PRINT OLD</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <button class="btn btn-danger "  id='print'>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-printer" viewBox="0 0 16 16">
                                        <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/>
                                        <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/>
                                        </svg>PRINT
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-5">
                        <div class="card mt-2 container-fluid " style="width: 100%; height:100% ; color: black; " >
                            <div class="row" >
                                <div  class="row ms-1 head">
                                    <div class="col-1">
                                        <img class="icon" src="./src/img/patient1.png" alt="">
                                    </div>
                                    <div class="col-11">
                                        <h3 for="">PAST PATIENT'S DETAILS</h3>
                                    </div> 
                                </div>
                                <div class="row mt-4 ms-1 table-responsive" style="height: 580px; overflow-y: auto;" >
                                   <table class="table table-hover col-12" id="regTable">
                                    <thead>
                                        <tr>
                                            <td style="font-size: larger;" >SERIAL</td>
                                            <td style="font-size: larger;" >NAME</td>
                                            <td style="font-size: larger;" >LV</td>
                                            <td style="font-size: larger;" >DOC</td>
                                            <td style="font-size: larger;">NP</td>
                                            <td style="font-size: larger;" >SEX</td>
                                        </tr>
                                    </thead>
                                    <tbody style=" font-size: larger; " id="pastPatient" >
                                    </tbody>
                                   </table>                                 
                                </div>
                            </div>
                            <div class="row mt-5">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mt-4">

            </div>
            </div>
        </div>
    </div>
    

   
  <script src="https://code.jquery.com/jquery-3.3.1.slim.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
   <!-- Import jQuery (required for Select2) -->
   <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
  <!-- Import Select2 JS -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
  

<script>

function handleInputChange(inputValue) {
            // Replace existing hyphens with an empty string
            let formattedValue = inputValue.replace(/-/g, '');

            // Assuming calculateAge is a function that calculates age based on the date
            if (inputValue.length >= 4) {
                const { years, months } = calculateAge(inputValue);
                document.getElementById('age').value = `${years} Y ${months} M`; // Set the age field
            }

            // Format the date value with hyphens
            if (formattedValue.length > 4) {
                formattedValue = formattedValue.slice(0, 4) + '-' + formattedValue.slice(4);
            }
            if (formattedValue.length > 7) {
                formattedValue = formattedValue.slice(0, 7) + '-' + formattedValue.slice(7);
            }

            // Update the input field with the formatted value
            document.getElementById('dateInput').value = formattedValue;

            // Clear previous timeout if user keeps typing
            if (window.dobDebounceTimeout) {
                clearTimeout(window.dobDebounceTimeout);
            }

            // Trigger server-side fetch: immediately if 10 chars or empty, or debounced (300ms) if length >= 4
            if (formattedValue.length === 10 || formattedValue.length === 0) {
                fetchPatients(formattedValue);
            } else if (formattedValue.length >= 4) {
                window.dobDebounceTimeout = setTimeout(() => {
                    fetchPatients(formattedValue);
                }, 300);
            }
        }

        // Event listener for the input field
        document.getElementById('dateInput').addEventListener('input', (event) => {
            handleInputChange(event.target.value);
        });
        
        
        function initializeMedicalHistorySelect2(options) {
      // Clear existing options
      $('.js-example-medical-history').empty();

      // Populate select options
      options.forEach(function(item) {
        if (item.medicalHistory && item.medicalHistory !== '') {
          $('.js-example-medical-history').append($('<option>', {
            value: item.id, 
            text: item.medicalHistory 
          }));
        }
      });

      // Initialize Select2
      $('.js-example-medical-history').select2({
        tags: true, // Allow adding new tags
        tokenSeparators: [',', ' '], // Define separators for multiple tags
        width: '100%' // Set width of the dropdown
      });
    }

     // Function to update Select2 dropdown with a specific option
 function selectMediHis(selectedOption) {
      $('.js-example-medical-history').val(selectedOption).trigger('change');
    }
    // Function to fetch medical history from PHP script
    function fetchMedicalHistory() {
      Loader.showSelect2Loading('.js-example-medical-history');
      AllergyAPI.fetchMedicalHistory().then(data => {
        initializeMedicalHistorySelect2(data);
        Loader.enableSelect2('.js-example-medical-history');
      }).catch(err => {
        console.error('Error fetching medical history:', err);
      });
    }

    // Call the function to fetch medical history when the page is ready
    $(document).ready(function() {
      fetchMedicalHistory();
    });
// Function to initialize Select2
function initializeSelect2(options) {
  // Clear existing options
  $('.js-example-basic-multiple').empty();

  // Populate select options
  options.forEach(function(item) {
    if (item.allergies && item.allergies !== '') {
      $('.js-example-basic-multiple').append($('<option>', {
        value: item.id,
        text: item.allergies
      }));
    }
  });

  // Initialize Select2
  $('.js-example-basic-multiple').select2({
    tags: true, // Allow adding new tags
    tokenSeparators: [',', ' '], // Define separators for multiple tags
    width: '100%' // Set width of the dropdown
  });
}

 // Function to update Select2 dropdown with a specific option
 function selectAllergie(selectedOption) {
      $('.js-example-basic-multiple').val(selectedOption).trigger('change');
    }

// Function to fetch allergies from PHP script
function fetchAllergies() {
  $.ajax({
    url: './api/allergies/fetch.php', // Path to your PHP script
    dataType: 'json',
    success: function(data) {
      initializeSelect2(data);
    },
    error: function(xhr, status, error) {
      console.error(xhr.responseText); // Log error message
      alert('SOMTHING NOT OK. PLEASE CONTACT DEVELOPER.'); // Show error message
    }
  });
}



    // Call the function to fetch allergies when the page is ready
    $(document).ready(function() {
      fetchAllergies();

    });
   
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Select2 for each select element
    $('.js-example-basic-multiple').select2();
    $('.js-example-medical-history').select2();

    // Adding event listeners for selection boxes to update input in real-time
    $('.js-example-basic-multiple, .js-example-medical-history').on('change', function() {
        updateInput();
    });

    // Adding event listener to update output when any input changes
   /* const inputs = document.getElementById('dateInput');
    inputs.forEach(input => {
        input.addEventListener('input', updateOutput);
    });*/
});

// Function to update input fields with real-time values
function updateInput() {
    const allergiesSelect = document.getElementById('allergies');
    const allergies = getSelectedOptions(allergiesSelect);

    const medicalHistorySelect = document.getElementById('medicalHistory');
    const medicalHistory = getSelectedOptions(medicalHistorySelect);

    document.getElementById('hideAllergies').value = allergies.length > 0 ? allergies.join(', ') : 'None';
    document.getElementById('hidePastMediHis').value = medicalHistory.join(', ');
}

function getSelectedOptions(selectElement) {
    const selectedOptions = [];
    for (let i = 0; i < selectElement.options.length; i++) {
        if (selectElement.options[i].selected) {
            selectedOptions.push(selectElement.options[i].text);
        }
    }
    return selectedOptions;
}

 function calculateAge(dob) {
    const birthDate = new Date(dob);
    const currentDate = new Date();

    let years = currentDate.getFullYear() - birthDate.getFullYear();
    let months = currentDate.getMonth() - birthDate.getMonth();

    if (months < 0 || (months === 0 && currentDate.getDate() < birthDate.getDate())) {
        years--;
        months += 12;
    }

    return { years, months };
}

let fetchPatientsLoadingInterval;

function fetchPatients(dob = '') {
    const table = document.getElementById('regTable');
    const tableContainer = document.querySelector('.table-container');
    const tbody = document.getElementById('pastPatient');
    
    // Add blurred class to table
    if (table) table.classList.add('table-blurred');

    // Create skeleton placeholder rows if empty so blur effect is visually apparent
    if (tbody && tbody.children.length === 0) {
        tbody.innerHTML = Array(6).fill(0).map(() => `
            <tr>
                <td class="dob-hidden-column">--</td>
                <td>46400</td>
                <td>Patient Name...</td>
                <td>2026/07/28</td>
                <td>SG</td>
                <td>--</td>
                <td>Male</td>
            </tr>
        `).join('');
    }

    // Create or locate overlay container element
    let overlay = document.getElementById('pastPatientOverlay');
    if (!overlay && tableContainer) {
        overlay = document.createElement('div');
        overlay.id = 'pastPatientOverlay';
        overlay.className = 'table-loading-overlay';
        tableContainer.appendChild(overlay);
    }

    const messages = [
        "Loading...",
        "Fetching patient records...",
        "Almost there..."
    ];
    let msgIndex = 0;

    if (overlay) {
        overlay.innerHTML = `
            <div style="background: rgba(30, 41, 59, 0.9); color: #ffffff; padding: 14px 24px; border-radius: 30px; box-shadow: 0 10px 25px rgba(0,0,0,0.25); font-weight: 600; font-size: 1.05rem; display: flex; align-items: center; gap: 12px; backdrop-filter: blur(4px);">
                <i class="fas fa-circle-notch fa-spin" style="color: #f59e0b; font-size: 1.25rem;"></i>
                <span id="pastPatient-msg" style="transition: opacity 0.3s ease;">${messages[0]}</span>
            </div>
        `;

        if (window.fetchPatientsLoadingInterval) clearInterval(window.fetchPatientsLoadingInterval);

        window.fetchPatientsLoadingInterval = setInterval(() => {
            msgIndex = (msgIndex + 1) % messages.length;
            const msgEl = document.getElementById('pastPatient-msg');
            if (msgEl) {
                msgEl.style.opacity = 0;
                setTimeout(() => {
                    msgEl.textContent = messages[msgIndex];
                    msgEl.style.opacity = 1;
                }, 300);
            } else {
                clearInterval(window.fetchPatientsLoadingInterval);
            }
        }, 2500);
    }

    function removeLoader() {
        if (window.fetchPatientsLoadingInterval) clearInterval(window.fetchPatientsLoadingInterval);
        const existingOverlay = document.getElementById('pastPatientOverlay');
        if (existingOverlay) existingOverlay.remove();
        if (table) table.classList.remove('table-blurred');
    }

    PatientAPI.fetchAllNfc(dob)
        .then(data => {
            removeLoader();
            // Process the fetched data and populate the table
            populateSearchableTable(data);
        })
        .catch(error => {
            removeLoader();
            console.error('Error fetching data:', error);
            Loader.showTableError('pastPatient', 6, 'Failed to load past patients.');
        });
}

fetchPatients();

function populateSearchableTable(data) {
    // Get the table body element
    const tableBody = document.getElementById('pastPatient');

    // Clear any existing rows
    tableBody.innerHTML = '';

    // Add new rows
    data.forEach(patient => {
        const row = document.createElement('tr');
        row.setAttribute('data-patient-id', patient.patient_id);

        // Create cells for each field
        const dobCell = document.createElement('td');
        dobCell.textContent = patient.dob;
        dobCell.className = 'dob-hidden-column'; // Add class to hide the column
        row.appendChild(dobCell);

        const serialCell = document.createElement('td');
        serialCell.textContent = patient.serial;
        row.appendChild(serialCell);

        const nameCell = document.createElement('td');
        nameCell.textContent = (patient.name || '').toUpperCase();
        nameCell.className = 'name';
        row.appendChild(nameCell);

        const lvCell = document.createElement('td');
        lvCell.textContent = formatDate(patient.created_at) || 'N/A'; // Display lv if it exists
        row.appendChild(lvCell);

        const doctorCell = document.createElement('td');
        doctorCell.textContent = patient.doctor_code || patient.doctor || 'N/A';
        row.appendChild(doctorCell);

        const remainCell = document.createElement('td');
        remainCell.textContent = patient.remain !== null ? patient.remain : 'N/A';
        row.appendChild(remainCell);

        const sexCell = document.createElement('td');
        sexCell.textContent = patient.sex === '0' ? 'Male' : 'Female';
        sexCell.className = 'sex';
        row.appendChild(sexCell);

        // Add click event listener to the row to fetch history on demand
        row.addEventListener('click', () => {
            const patientId = patient.patient_id;
            
            // Show loading indicator in target areas
            document.querySelector('#hideTable tbody').innerHTML = `<tr><td colspan="10" class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading history...</td></tr>`;
            
            PatientAPI.fetchHistory(patientId)
                .then(historyData => {
                    populateInputFields(historyData);
                })
                .catch(err => {
                    console.error('Error fetching patient history:', err);
                    document.querySelector('#hideTable tbody').innerHTML = `<tr><td colspan="10" class="text-center text-danger">Failed to load history</td></tr>`;
                });
        });

        // Append the row to the table body
        tableBody.appendChild(row);
    });
}

function populateInputFields(historyData) {
    if (!historyData || historyData.length === 0) {
        console.log('No visits found for the patient.');
        return;
    }

    const latestPatients = historyData; // Limited to max 4 on backend
    const latestVisit = historyData[0];

    // Populate history table
    populateHiddenTable(latestPatients);

    // Calculate age
    const { years, months } = calculateAge(latestVisit.dob);
    const currentTime = new Date();
    const formattedDate = `${currentTime.getFullYear()}-${currentTime.getMonth() + 1}-${currentTime.getDate()}`;
    const rt = `${currentTime.getHours()}:${currentTime.getMinutes()}`;

    // Update fields with the latest visit data
    document.getElementById('oppointment').value = latestVisit.oppointment || '';
    
    // Keep the nurse's selected session doctor unchanged

    if (latestVisit.allergy_ids) {
        const allergyIdArr = latestVisit.allergy_ids.split(',').filter(Boolean);
        $('.js-example-basic-multiple').val(allergyIdArr).trigger('change');
    } else if (latestVisit.allergies) {
        selectAllergie(latestVisit.allergies);
    }

    if (latestVisit.condition_ids) {
        const conditionIdArr = latestVisit.condition_ids.split(',').filter(Boolean);
        $('.js-example-medical-history').val(conditionIdArr).trigger('change');
    } else if (latestVisit.medicalHistory) {
        selectMediHis(latestVisit.medicalHistory);
    }

    document.getElementById('tel').value = latestVisit.tel || '';
    document.getElementById('name').value = (latestVisit.name || '').toUpperCase();
    document.getElementById('dateInput').value = latestVisit.dob || '';
    document.getElementById('age').value = `${years} Y ${months} M`; // Set the age field
    
    // Populate NFC fields
    if (document.getElementById('nfc_card_id')) document.getElementById('nfc_card_id').value = latestVisit.nfc_card_id || '';
    if (latestVisit.nfc_card_id) {
        if (document.getElementById('nfc-badge')) document.getElementById('nfc-badge').textContent = 'EXISTS';
        if (document.getElementById('nfc-badge')) document.getElementById('nfc-badge').style.color = '#10b981'; // Green
    } else {
        if (document.getElementById('nfc-badge')) document.getElementById('nfc-badge').textContent = 'NEW';
        if (document.getElementById('nfc-badge')) document.getElementById('nfc-badge').style.color = '#374151';
    }

    const state = latestVisit.status;

    document.getElementById('special').checked = state === '0';
    document.getElementById('n-special').checked = state === '1';
    document.getElementById('male').checked = latestVisit.sex === '0';
    document.getElementById('female').checked = latestVisit.sex === '1';

    //<-----Populate hidden fields start-------->
    document.getElementById('hideName').value = (latestVisit.name || '').toUpperCase();
    document.getElementById('tel').value = latestVisit.tel;
    const selectedAllergiesText = getSelectedOptions(document.getElementById('allergies')).join(', ');
    const selectedMediHisText = getSelectedOptions(document.getElementById('medicalHistory')).join(', ');
    document.getElementById('hideAllergies').value = selectedAllergiesText || latestVisit.allergies || 'None';
    document.getElementById('hidePastMediHis').value = selectedMediHisText || latestVisit.medicalHistory || '';
    document.getElementById('hideBday').value = `${latestVisit.dob}   ( ${latestVisit.sex === '1' ? 'F' : 'M'} )  ${formattedDate} ${rt}`;
    document.getElementById('hideAge').value = `${years} Y ${months} M      ${getSelectedDoctorCode()}`;
    document.getElementById('hideTel').value = latestVisit.tel;
    //<-----------Populate hidden fields end-------------->
}

function populateHiddenTable(latestPatients) {
    const filteredPatients = latestPatients.map(patient => ({
        serial: patient.serial,
        created_at: formatDate(patient.created_at),
        doctor: patient.doctor_code || patient.doctor || '',
        medicalProblem: patient.medicalProblem,
        cashNurse: patient.cashNurse_code || patient.cashNurse || '',
        pharmacyNurse: patient.pharmacyNurse_code || patient.pharmacyNurse || '',
        nextVisitDate: patient.nextVisitDate,
        jmc: patient.jmc,
        jd: patient.jd,
        remain: patient.remain
    }));

    const tableBody = document.querySelector('#hideTable tbody');
    tableBody.innerHTML = ''; // Clear existing table rows

    filteredPatients.forEach(patient => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${patient.serial}</td>
            <td>${patient.created_at}</td>
            <td>${patient.doctor}</td>
            <td>${patient.medicalProblem}</td>
            <td>${patient.cashNurse}</td>
            <td>${patient.pharmacyNurse}</td>
            <td>${patient.nextVisitDate}</td>
            <td>${patient.jmc}</td>
            <td>${patient.jd}</td>
            <td>${patient.remain}</td>
        `;
        tableBody.appendChild(row);
    });

    console.log('Table populated with filtered data');
}


var dateInput = document.getElementById('dateInput');
var namesInput = document.getElementById('name');

  // Patient names are stored in uppercase: convert while typing/pasting,
  // keeping the cursor where the nurse is editing
  namesInput.addEventListener('input', function() {
    var start = this.selectionStart;
    var end = this.selectionEnd;
    this.value = this.value.toUpperCase();
    if (start !== null) {
        this.setSelectionRange(start, end);
    }
  });

  function refreshDateInput() {
    // Clear the input field
    dateInput.value = ''; 
  }

  function clearFields() {
    location.reload();
}

function logout() {
        // Perform AJAX request to logout.php
        var xhr = new XMLHttpRequest();
        AuthAPI.logout().then(() => window.location.href = "./index.php");
    }
    $(document).ready(function() {
  $('#dropdownMenuButton').click(function() {
    $(this).parent().toggleClass('show');
  });
});


// Variable to store the fetched data
var data;
// Fetch data from the PHP script
PatientAPI.fetchLastTen()
    .then(initialData => {
        // Log the data to the console
        //console.log("data", initialData);

        // Store the data in the variable
        data = initialData;

        // Extract the last 10 DOB
        var last10DOB = data.slice(0, 11).map(item => item.dob);

        // Get the dropdown menu element
        var dropdownMenu = document.getElementById('dropdownMenuButton');

        // Populate the dropdown menu with the last 10 DOB
        last10DOB.forEach(dob => {
            var option = document.createElement('option');
            option.text = dob;
            dropdownMenu.add(option);
        });

        // Add event listener to the dropdown menu
        dropdownMenu.addEventListener('change', function () {
            // Get the selected DOB
            var selectedDOB = dropdownMenu.value;

            // Call a function to print data based on the selected DOB
            document.getElementById('dateInput').value = selectedDOB;
           // printDataByDOB(selectedDOB);
           handleInputChange(selectedDOB);
        });
    })
    .catch(error => console.error('Error:', error));

// Function to print data based on selected DOB


function formatDate(dateString) {
    const date = new Date(dateString);
    const year = date.getFullYear();
    const month = (date.getMonth() + 1).toString().padStart(2, '0'); // Add 1 to month since it's zero-based
    const day = date.getDate().toString().padStart(2, '0');

    return `${year}/${month}/${day}`;
    console.log(year, month, day);

}

    // Function to fetch data from the PHP file using AJAX
    function fetchDoctors() {
        // Make an AJAX request to the PHP file
        DoctorAPI.fetchAll().then(data => { populateSelectOptions(data); }).catch(err => console.error(err));
    }

    // Call the fetchData function
    fetchDoctors();

    // Function to populate select options
    function getSelectedDoctorCode() {
    const doctorSelect = document.getElementById('doctor');
    if (!doctorSelect || doctorSelect.selectedIndex < 0) return '';
    const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
    return selectedOption && selectedOption.value ? selectedOption.text : '';
}

function populateSelectOptions(data) {
    var selectElement = document.getElementById("doctor");
    var docNameInput = document.getElementById("docName");

    // Retrieve the saved doctor ID from localStorage
    var savedDoctorId = localStorage.getItem("selectedDoctorId");
    var savedIndex = localStorage.getItem("selectedDoctorIndex");

    // Clear existing options and set a default option
    selectElement.innerHTML = '<option value="" selected>Select Doctor</option>';

    // Loop through the data and add options to the select element
    for (var i = 0; i < data.length; i++) {
        var option = document.createElement("option");
        option.value = data[i].id; // Primary key ID
        option.text = data[i].userCode;
        selectElement.add(option);
    }

    // Restore the saved doctor ID if it exists in the options
    if (savedDoctorId) {
        selectElement.value = savedDoctorId;
    }
    if (!selectElement.value && savedIndex) {
        selectElement.selectedIndex = parseInt(savedIndex, 10) || 0;
    }

    // Update the input field with the selected doctor's full name
    updateDocNameInput();

    // Add an event listener for the 'change' event on the select element
    selectElement.addEventListener("change", function () {
        // Save the selected doctor ID and index to localStorage
        localStorage.setItem("selectedDoctorId", selectElement.value);
        localStorage.setItem("selectedDoctorIndex", selectElement.selectedIndex);

        // Update the input field with the selected doctor's full name
        updateDocNameInput();
    });

    function updateDocNameInput() {
    // Get the selected index
    var selectedIndex = selectElement.selectedIndex;

    // Update the input field with the selected doctor's full name
    if (selectedIndex > 0) {
        var selectedDoctor = data[selectedIndex - 1].fullName;
        var selectedDoctorId = data[selectedIndex - 1].id;
        docNameInput.value = selectedDoctor;

        fetchPatientCount(selectedDoctorId);
    } else {
        // Clear the input field if no doctor is selected
        docNameInput.value = "";
    }
  }

  function fetchPatientCount(doctorId) {
    PatientAPI.fetchCount(doctorId).then(response => { 
        if(response && response.success) {
            document.getElementById('patientCount').value = response.patientCount; 
        }
    });
  }
}


//<-----------------Send Data To Data Base Start------------------------->


document.addEventListener('DOMContentLoaded', function() {
    function gatherFormData() {

        const currentTime = new Date();
        const dayOfMonth = currentTime.getDate(); // Get the day of the month (1–31)
        const year = currentTime.getFullYear();
        const month = currentTime.getMonth() + 1; // Add 1 to month since it's zero-based
        const hours = currentTime.getHours();
        const minutes = currentTime.getMinutes();
        const seconds = currentTime.getSeconds();
        const rt = hours + ':' + minutes;
        

        // Assuming you want to display the day, month, and year
        const formattedDate = `${year}-${month}-${dayOfMonth}`;

        var docName = document.getElementById('doctor').value;
        var oppointment = document.getElementById('oppointment').value;

        var age = document.getElementById('age').value;
        document.getElementById('hideAge').value = age.trim() +'                  '+ getSelectedDoctorCode();

        var name = document.getElementById('name').value.trim().replace(/\s+/g, ' ').toUpperCase();
        document.getElementById('name').value = name;
        document.getElementById('hideName').value = name;

        var tel = document.getElementById('tel').value;
        document.getElementById('hideTel').value= tel;

        var nfc_card_id = document.getElementById('nfc_card_id').value;

        var nurse = document.getElementById('nurseCode').value;

        var sex = document.querySelector('input[name="sex"]:checked').value;
       // document.getElementById('hideSex').value = sex;
       if (sex == 0){
        sex = 'M'
       }
       else if (sex== 1){
        sex= 'F'
       }
       else{
        sex='!!'
       }

       var dateInput = document.getElementById('dateInput').value;
        document.getElementById('hideBday').value = dateInput + '   ( ' + sex + '  )  ' +formattedDate +'  '+ rt;

        
        var allergiesSelect = document.getElementById('allergies');
        var allergiesValue = document.getElementById('allergies').value;
        var allergies = [];
        for (var i = 0; i < allergiesSelect.options.length; i++) {
            if (allergiesSelect.options[i].selected) {
                allergies.push(allergiesSelect.options[i].value);
            }
        }
        
        var medicalHistorySelect = document.getElementById('medicalHistory');
        var medicalHistory = [];
        for (var j = 0; j < medicalHistorySelect.options.length; j++) {
            if (medicalHistorySelect.options[j].selected) {
                medicalHistory.push(medicalHistorySelect.options[j].value);
            }
        }
        
       var status = document.querySelector('input[name="status"]:checked').value;
        //console.log(status);
        
        if (status == 1){
            //console.log('Irregular');
           document.getElementById('star').textContent = ' ';

        }
        else if (status == 0){
           // console.log('Regular');
           document.getElementById('star').textContent = 'R';
        }

        return {
            docName: docName,
            oppointment: oppointment,
            dateInput: dateInput,
            age: age,
            name: name,
            tel: tel,
            sex: sex,
            nurse: nurse,
            allergies: allergies,
            medicalHistory: medicalHistory,
            status: status,
            nfc_card_id: nfc_card_id
        };
    }

    function sendData(data, callback) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', './api/patient/send-nfc.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (xhr.status === 200) {
                console.log(xhr.responseText);
                alert("Patient Saved successfully");
                location.reload();
            } else {
                console.error(xhr.statusText);
                alert("SOMETHING WRONG. PLEASE CONTACT DEVELOPER");
            }
            if (callback) callback();
        };
        
        xhr.send(
            'docName=' + encodeURIComponent(data.docName) + 
            '&oppointment=' + encodeURIComponent(data.oppointment) + 
            '&dateInput=' + encodeURIComponent(data.dateInput) + 
            '&age=' + encodeURIComponent(data.age) + 
            '&name=' + encodeURIComponent(data.name) + 
            '&tel=' + encodeURIComponent(data.tel) + 
            '&sex=' + encodeURIComponent(data.sex) + 
            '&nurse=' + encodeURIComponent(data.nurse) + 
            '&allergies=' + encodeURIComponent(data.allergies) + 
            '&medicalHistory=' + encodeURIComponent(data.medicalHistory) + 
            '&status=' + encodeURIComponent(data.status) +
            '&nfc_card_id=' + encodeURIComponent(data.nfc_card_id)
        );
    }

    function handleSubmitOrPrint(event, isPrint) {
        var formData = gatherFormData();

        if (!formData.age) {
            alert("PLEASE ENTER BIRTH DAY  BEFORE SAVE THE DATA");
            return;
        }
        if (formData.docName == 'SELECT' || !formData.docName) {
            alert("PLEASE SELECT DOCTOR BEFORE SAVE THE DATA");
            return;
        }
        if (formData.allergiesValue == '') {
            alert("THE ALLERGIES NOT TO BE EMPTY");
            return;
        }

        window.print();
        sendData(formData, function() {
            if (isPrint) {
                setTimeout(function() {
                }, 1000); // Delay to ensure the alert is displayed before printing
            }
        });
    }

    document.getElementById('submit').addEventListener('click', function(event) {
        handleSubmitOrPrint(event, false);
    });
    document.getElementById('print').addEventListener('click', function(event) {
        handleSubmitOrPrint(event, true);
    });
});


//<-------------------------End data send toi data base------------------------------------->

//<-------------------------NFC Scan Lookup Logic----------------------------------------->
    
    // Add Toast Container to the body dynamically
    const toastHtml = `
    <div class="position-fixed top-0 end-0 p-3" style="z-index: 1050">
        <div id="nfcToast" class="toast align-items-center text-white bg-primary border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="nfcToastBody">
                    Message
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>`;
    document.body.insertAdjacentHTML('beforeend', toastHtml);

    const nfcInput = document.getElementById('nfc_card_id');
    const nfcBadge = document.getElementById('nfc-badge');
    const nfcToastElement = document.getElementById('nfcToast');
    let nfcToast;
    if (typeof bootstrap !== 'undefined') {
        nfcToast = new bootstrap.Toast(nfcToastElement);
    }

    function showToast(message, isSuccess = true) {
        document.getElementById('nfcToastBody').textContent = message;
        nfcToastElement.classList.remove('bg-primary', 'bg-success', 'bg-warning', 'bg-danger');
        nfcToastElement.classList.add(isSuccess ? 'bg-success' : 'bg-warning');
        if (nfcToast) nfcToast.show();
        else alert(message); // Fallback
    }

    // Handle NFC Reader input (Enter key)
    nfcInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault(); // Prevent form submission
            const uid = this.value.trim();
            if (uid) {
                lookupByNfcCard(uid);
            }
        }
    });

    function lookupByNfcCard(uid) {
        // Show loading state
        nfcBadge.textContent = '...';
        nfcBadge.style.color = '#d97706';
        nfcInput.style.borderColor = '#d97706';

        PatientAPI.fetchByNfc(uid)
            .then(data => {
                if (data.found && data.patient) {
                    populateFromNfc(data.patient);
                } else {
                    // Not found - New Patient
                    nfcBadge.textContent = 'NEW';
                    nfcBadge.style.color = '#374151';
                    nfcInput.style.borderColor = '#0ea5e9';
                    document.getElementById('visit_count_display').value = '—';
                    showToast('Card not registered — registering as new patient', false);
                }
            })
            .catch(error => {
                console.error("NFC Lookup Error:", error);
                nfcBadge.textContent = 'ERROR';
                nfcBadge.style.color = '#dc2626';
                nfcInput.style.borderColor = '#dc2626';
            });
    }

    function populateFromNfc(patient) {
        // Visual flash effect
        const formCard = document.querySelector('.card.mt-2');
        if (formCard) {
            formCard.style.transition = 'box-shadow 0.3s';
            formCard.style.boxShadow = '0 0 15px #10b981';
            setTimeout(() => { formCard.style.boxShadow = 'none'; }, 800);
        }

        // Set basic text fields
        document.getElementById('name').value = (patient.name || '').toUpperCase();
        document.getElementById('tel').value = patient.tel || '';
        document.getElementById('oppointment').value = patient.oppointment || '';
        
        // Set dateInput and trigger input event
        document.getElementById('dateInput').value = patient.dob || '';
        document.getElementById('dateInput').dispatchEvent(new Event('input'));
        
        // Calculate and set age safely using the existing calculateAge function
        if (patient.dob) {
            const { years, months } = calculateAge(patient.dob);
            document.getElementById('age').value = `${years} Y ${months} M`;
        }

        // Set radio buttons (using loose equality because prepared statements return ints, while JS expects strings)
        const state = patient.status;
        document.getElementById('special').checked = state == '0';
        document.getElementById('n-special').checked = state == '1';
        document.getElementById('male').checked = patient.sex == '0';
        document.getElementById('female').checked = patient.sex == '1';

        // Keep the nurse's selected session doctor unchanged

        // Select2 fields (medical history & allergies) - pre-select by ID if available, else by name
        if (patient.allergy_ids) {
            const allergyIdArr = patient.allergy_ids.split(',').filter(Boolean);
            $('.js-example-basic-multiple').val(allergyIdArr).trigger('change');
        } else {
            const allergyArr = (patient.allergies || '').split(',').map(s => s.trim()).filter(Boolean);
            $('.js-example-basic-multiple').val(allergyArr).trigger('change');
        }

        if (patient.condition_ids) {
            const conditionIdArr = patient.condition_ids.split(',').filter(Boolean);
            $('.js-example-medical-history').val(conditionIdArr).trigger('change');
        } else {
            const mediArr = (patient.medicalHistory || '').split(',').map(s => s.trim()).filter(Boolean);
            $('.js-example-medical-history').val(mediArr).trigger('change');
        }

        // === Set hidden print fields directly ===
        const currentTime = new Date();
        const formattedDate = `${currentTime.getFullYear()}-${currentTime.getMonth() + 1}-${currentTime.getDate()}`;
        const rt = `${currentTime.getHours()}:${currentTime.getMinutes()}`;
        const sexLabel = patient.sex == '1' ? 'F' : 'M';

        document.getElementById('hideName').value = (patient.name || '').toUpperCase();
        document.getElementById('hideTel').value = patient.tel || '';
        const selectedAllergiesText = getSelectedOptions(document.getElementById('allergies')).join(', ');
        const selectedMediHisText = getSelectedOptions(document.getElementById('medicalHistory')).join(', ');
        document.getElementById('hideAllergies').value = selectedAllergiesText || patient.allergies || 'None';
        document.getElementById('hidePastMediHis').value = selectedMediHisText || patient.medicalHistory || '';
        document.getElementById('hideBday').value = `${patient.dob}   ( ${sexLabel} )  ${formattedDate}  ${rt}`;
        
        if (patient.dob) {
             const { years, months } = calculateAge(patient.dob);
             document.getElementById('hideAge').value = `${years} Y ${months} M      ${getSelectedDoctorCode()}`;
        } else {
             document.getElementById('hideAge').value = `      ${getSelectedDoctorCode()}`;
        }
        // ========================================

        // Update NFC Badge
        nfcBadge.textContent = 'EXISTS ✓';
        nfcBadge.style.color = '#10b981'; // Green
        nfcInput.style.borderColor = '#10b981';
        showToast(`Patient found: ${(patient.name || '').toUpperCase()}`, true);

        // Fetch visit count → populate display & check milestone
        if (patient.nfc_card_id) {
            VisitAPI.getCount(patient.nfc_card_id)
                .then(data => {
                    if (data.success) {
                        const suffix = data.current_visit === 1 ? 'st' : data.current_visit === 2 ? 'nd' : data.current_visit === 3 ? 'rd' : 'th';
                        document.getElementById('visit_count_display').value = `Visit #${data.current_visit} (${data.visit_count} previous)`;
                        if (data.is_milestone) {
                            showMilestoneNotification((patient.name || '').toUpperCase(), data.current_visit);
                        }
                    }
                })
                .catch(err => console.error('Visit Count Error:', err));
        } else {
            document.getElementById('visit_count_display').value = '—';
        }

        // Filter the history table to show this patient's past visits
        if (typeof window.patientsData !== 'undefined') {
            const matchingPatients = window.patientsData.filter(p => 
                p.name == patient.name && p.dob == patient.dob && p.sex == patient.sex
            );
            matchingPatients.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
            const latestPatients = matchingPatients.slice(0, 4);
            if (latestPatients.length > 0) {
                populateHiddenTable(latestPatients);
            }
        }
    }

//<-------------------------End NFC Scan Lookup Logic------------------------------------->

    // Simple bottom-right milestone toast
    function showMilestoneNotification(patientName, visitCount) {
        const suffix = visitCount === 1 ? 'st' : visitCount === 2 ? 'nd' : visitCount === 3 ? 'rd' : 'th';
        const toast = document.getElementById('milestoneToast');
        toast.innerHTML = `<strong>🟡 Discount Alert &#8212; Visit #${visitCount}</strong>${patientName} is on their ${visitCount}${suffix} visit. Consider allocating a discount.`;
        toast.style.display = 'block';
        // Auto-dismiss after 8 seconds
        clearTimeout(window._milestoneTimer);
        window._milestoneTimer = setTimeout(() => { toast.style.display = 'none'; }, 8000);
    }

</script>




<!-- Milestone bottom-right toast -->
<div id="milestoneToast"></div>

</body>

</html>
