<?php
defined('_JEXEC') or die;
$wa = $this->document->getWebAssetManager();
$wa->useScript('jquery');

?>
<?php
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
?>

<div class="container-fluid">
  <h2>AI Dashboard</h2>
  <div id="podcastLoader" style="display:none;">
    <div class="loader-overlay">
      <div class="spinner"></div>
      <p>Creating Podcast, this may take few minutes...</p>
    </div>
  </div>

  <form method="post" enctype="multipart/form-data" class="podcast-form">
    <div class="row">
      <div class="card">
        <div class="card-header" style="display:block;">
          <div class="row">
            <div class="col-sm-3">
              <h4 class="">Chatbot Content :</h4>
            </div>
            <div class="upload-box col-sm-6">
              <input type="file" id="fileInput" name="file" accept=".pdf,.txt" hidden />
              <label for="fileInput" class="upload-label">
                <div class="upload-icon">⬆️</div>
                <p>Drag & Drop files here<br /><span>or click to upload</span>
                </p>
              </label>
              <p> Note: You can use these uploaded files while interacting with
                the chatbot.</p>
              <div id="selectedFileName" style="margin-top:10px; font-weight:500; color:#333;"></div>
            </div>
            <div class="col-sm-3">
              <div class="mb-10 col-sm-12 mt-10">
                <button type="button" id="uploadBtn" style="width: 100%" class="btn btn-primary">
                  Upload
                </button>
              </div>

              <p id="uploadStatus"></p>
            </div>
          </div>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="mb-20 col-sm-12">
              <p class="sub-heading">Uploaded Files :</p>
              <?php if (!empty($this->s3Files)): ?>
                <div id="uploaded_files" class="d-flex mt-20" style="overflow-x:auto; white-space:nowrap;">

                  <?php
                  $bucket = 'ai-vowel';
                  $region = 'ap-south-1';

                  // Group files into chunks of 3
                  $chunks = array_chunk($this->s3Files, 3);

                  foreach ($chunks as $chunk) {
                    echo '<div class="file-column me-3" 
                 style="min-width:200px; display:flex; flex-direction:column; gap:10px;">';

                    foreach ($chunk as $file) {
                      $s3Key = "vowel5.vowel.work/input/" . basename($file);
                      $directUrl = "https://{$bucket}.s3.{$region}.amazonaws.com/{$s3Key}";
                      $filenameOnly = basename($file);

                      echo '
          <div class="file-item border rounded p-2">
            <label class="file-label d-flex align-items-center">
              <input
                type="checkbox"
                class="me-2"
                name="selected_files[]"
                value="' . htmlspecialchars($s3Key) . '"
              />
              <a class="file-name"
                 href="' . htmlspecialchars($directUrl) . '"
                 target="_blank"
              >' . htmlspecialchars($filenameOnly) . '</a>
            </label>
          </div>';
                    }

                    echo '</div>'; // close file-column
                  }
                  ?>

                </div>
              <?php else: ?>
                <p>No S3 files found in the specified location or an error occurred.</p>
              <?php endif; ?>

            </div>
            <div class="card-fooer">
              <div class=" d-flex  pull-right  mt-30" style="width: 80%; ">
                <button id="uploadButton" type="submit" name="action" class="btn btn-primary mr-10"
                  value="add_to_Chatbot" width="100%" style="width: 33.3%; ">
                  Add file to chatbot
                </button>

                <button type="button" id="openBtn" name="action" class="btn btn-primary mr-10" style="width: 33.3%;"
                  value="create_podcast">
                  Create Mobile Lesson
                </button>

                <button id="createPodcast" type="submit" name="action" class="btn btn-primary" value="create_podcast"
                  width="100%" style="width: 33.3%;">
                  Create Podcast
                </button>

              </div>
            </div>
          </div>
          <!--row-->
        </div>
        <!--card-body-->
      </div>
      <!--card end-->
    </div>
    <!--row end-->

    <div class="row mt-20">
      <div class="card">
        <div class="card-header">
          <div class="col-sm-7">
            <h4 class="card-title">Lesson Library.</h4>
          </div>
          <div class="text-right col-sm-5">
            <div id="customOverlay">
              <div class="custom-modal-box modal-lg">

                <!-- Header -->
                <div class="custom-modal-header">
                  Enter Your Prompt
                  <span class="close-icon" id="closeBtn">&times;</span>
                </div>

                <!-- Body -->
                <div class="custom-modal-body">

                  <!-- Selected files -->
                  <div id="selectedFilesBox" class="selected-files">
                    <strong>Selected Files:</strong>
                  </div>

                  <!-- Title -->
                  <div class="row">
                    <div class="form-group col-sm-6">
                      <label for="promptTitle">Title</label>
                      <input type="text" id="promptTitle" class="form-control"
                        placeholder="Enter topic to create lesson..." />
                    </div>
                    <div class="form-group col-sm-6">
                      <label for="targetAudience">Target Audience</label>
                      <input type="text" id="targetAudience" class="form-control"
                        placeholder="Enter Target Audience.." />
                    </div>
                  </div>
                  <!-- specific area -->
                  <div class="form-group">
                    <label for="areaInput">Any specific area you want to cover</label>
                    <div id="specificArea" class="tags-input form-control d-flex flex-wrap"
                      style="min-height: 40px; cursor: text;">
                      <input type="text" id="areaInput" class="tags-input-field border-0 flex-grow-1"
                        placeholder="Type and press Enter..." style="outline: none;" />
                    </div>
                  </div>
                  <!-- Prompt -->
                  <div class="form-group">
                    <label for="userPrompt">Prompt</label>
                    <textarea id="userPrompt" rows="6" class="form-control"
                      placeholder="Enter detailed prompt..."></textarea>
                  </div>



                  <!-- Footer -->
                  <div class="modal-footer">
                    <button type="button" id="submitPromptBtn" class="btn btn-primary" onclick="submitPrompt(event)">Next (may take a few
                      seconds)</button>
                  </div>

                  <!-- Response area -->
                  <div id="responseBox" class="response-box" style="display:none;"></div>
                </div>
              </div>
            </div>
            <!-- --modal overlay end-->

            <!-- --modal overlay end-->

            <!-- Slide modal 1 -->
            <div id="slidesModal" style="display:none;">
              <div class="custom-modal-box modal-lg">
                <div class="custom-modal-header">
                  Mobile Lesson Preview
                  <span class="close-icon" id="closeSlidesBtn">&times;</span>
                </div>

                <div class="custom-modal-body">
                  <div class="chat-input-wrapper" style="overflow-y:scroll;">
                    <div id="slidesContainer"></div>
                  </div>
                  <div class="modal-footer mt-10"><button id="generateImagesBtn" class="btn btn-primary"
                      onclick="submitGenerateImages(event)">Generate Images (may take some time)</button></div>
                </div>
              </div>
            </div>
            <!-- end of slides modal 1 -->


            <!-- Preview Modal -->
            <div id="previewModal" class="modal" style="display:none;">
              <div class="custom-modal-box modal-lg">
                <div class="custom-modal-header">
                  Final Preview
                  <span class="close-icon" id="closePreviewModal">&times;</span>
                </div>

                <div class="custom-modal-body">
                  <div class="chat-input-wrapper" style="overflow-y:scroll;width:100%;margin:auto;">
                    <div id="previewContainer"></div>
                  </div>
                  <div class="modal-footer mt-10"><button id="SaveBtn" class="btn btn-primary"
                      onclick="submitSaveLesson(event)">Save</button></div>
                </div>
              </div>
            </div>

            <!-- Confirmation Modal -->
            <div id="confirmationModal" class="modal" style="display:none;">
              <div class="custom-modal-box confirmationModalbox">
                <div class="custom-modal-header">
                  ✅ Success
                  <span class="close-icon" id="closeConfirmModal">&times;</span>
                </div>

                <div class="custom-modal-body">
                  <div class="chat-input-wrapper confirmationModal-body" style="overflow-y:auto;">
                    <div id="confirmtationContainer" style="margin:auto;">
                      <div class="sucess-note">
                        🎉 <span style="font-size:20px; font-weight:600;">Your lesson has been created
                          successfully!</span>
                      </div>
                    </div>
                  </div>
                  <br />
                  <div class="modal-footer mt-10"><button type="button" id="OKBtn" class="btn btn-primary">OK</button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="card-body">
          <table id="lessonsTable" class="table table-hover align-middle table-mobileLessons">
            <thead class="table">
              <tr>
                <th scope="col">Lesson Name</th>
                <th scope="col">Lesson Type</th>
                <th scope="col">Created Date</th>
                <th scope="col" class="text-center">View/Delete</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($this->mobileLessons as $index => $lesson): ?>
                <tr>
                  <td><?php echo htmlspecialchars($lesson->title ?? 'Lesson ' . ($index + 1)); ?></td>
                  <td>
                    <?php
                    echo htmlspecialchars(
                      $lesson->format == 'textmedia'
                      ? 'Mobile Lesson'
                      : ($lesson->format == 'video'
                        ? 'Podcast Lesson'
                        : $lesson->format)
                    );
                    ?>
                  </td>
                  <td>
                    <?php echo $lesson->added_date ? HTMLHelper::_('date', $lesson->added_date, Text::_('DATE_FORMAT_LC5'), 'Asia/Kolkata') : '—'; ?>
                  </td>
                  <td class="text-center">
                    <!-- View button -->
                    <!--<button type="button" class="btn btn-sm btn-view" title="View">👁️</button>-->
                    <button type="button" class="btn btn-sm btn-view" title="View">
                      <?php
                      echo $lesson->format == 'video'
                        ? '🎵'
                        : ($lesson->format == 'audio'
                          ? '🎧'
                          : '👁️');
                      ?>
                    </button>


                    <!-- Plain Modal -->
                    <div class="view-modal" style="display:none;">
                      <div class="custom-modal-box modal-lg">
                        <div class="custom-modal-header">
                          <?php echo htmlspecialchars($lesson->title); ?>
                          <span class="close-icon">&times;</span>
                        </div>
                        <div class="custom-modal-body" style="max-height:60vh; overflow-y:auto;">
                          <?php if ($lesson->format == 'video'): ?>
                            <!-- Video player -->
                            <video id="lessonVideo" width="100%" controls>
                              <source src="<?php echo htmlspecialchars($lesson->source); ?>" type="video/mp4">
                              Your browser does not support the video tag.
                            </video>
                          <?php else: ?>
                            <!-- Plain source/content -->
                            <?php echo $lesson->source; ?>
                          <?php endif; ?>
                        </div>
                      </div>
                    </div>


                    <span style="margin: 0 8px; color:#ccc;">|</span>

                    <!-- Delete button -->
                    <button class="btn btn-sm btn-delete" data-id="<?php echo (int) $lesson->id; ?>"
                      data-token="<?php echo Factory::getApplication()->getFormToken(); ?>" title="Delete"> 🗑️
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>


        <!--card-body-->
      </div>
      <!--card end-->
    </div>
    <!--row end-->
  </form>
</div>

<style>
  #podcastLoader {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 99999;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    color: #fff;
    font-size: 18px;
  }

  .loader-overlay {
    text-align: center;
  }

  .spinner {
    border: 8px solid #f3f3f3;
    border-top: 8px solid #007bff;
    border-radius: 50%;
    width: 60px;
    height: 60px;
    animation: spin 1s linear infinite;
    margin-bottom: 15px;
  }

  @keyframes spin {
    0% {
      transform: rotate(0deg);
    }

    100% {
      transform: rotate(360deg);
    }
  }

  .modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10000;
  }

  .slide-box {
    border-radius: 8px;
    padding: 10px;
    border: 1px solid #ccc;
    margin-bottom: 15px;
    flex: 1 1 calc(33.33% - 15px);
    background: #f9f9f9;
    min-width: 33.33%;
  }

  .slide-box h3 {
    margin: 0 0 10px 0;
  }

  .slide-box input {
    width: 100%;
    padding: 5px;
    margin-bottom: 8px;
    font-size: 13px;
  }

  .slide-box p {
    font-size: 14px;
    color: #333;
  }

  .ai-podcast-container {
    border: 1px solid #ccc;
    background: #fff;
    border-radius: 6px;
    padding: 15px;
    margin-bottom: 20px;
  }

  .card {
    margin-bottom: 1.875rem;
    background-color: #fff;
    transition: all 0.5s ease-in-out;
    position: relative;
    border: 0 solid transparent;
    border-radius: 6px;
    box-shadow: 0 0 13px 0 rgba(82, 63, 105, 0.05);
  }

  .card-header {
    border-color: #f0f0f0;
    position: relative;
    background: transparent;
    padding: 1.25rem 1.875rem 1.25rem;
    display: flex;
    /* justify-content: space-between; */
    /* align-items: center; */
  }

  .card-body {
    padding: 1.875rem;
    flex: 1 1 auto;
  }

  .btn {
    padding: 0.638rem 1.5rem;
    border-radius: 6px;
    font-weight: 500;
    font-size: 1rem;
  }

  .form-label {
    padding-top: calc(0.375rem + 1px);
    padding-bottom: calc(0.375rem + 1px);
    margin-bottom: 0;
    font-size: 16px;
    line-height: 1.5;
  }

  .form-check-label,
  .form-check-input {
    padding-bottom: calc(0.375rem + 3px);
    font-size: 16px;
  }

  .list-group-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.5rem;
  }

  .item-left {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .item-title {
    font-weight: 600;
    color: #003366;
  }

  .item-subtitle {
    font-size: 13px;
    color: #666;
  }

  .item-actions {
    display: flex;
    gap: 12px;
  }

  .item-actions i {
    cursor: pointer;
    font-size: 18px;
    color: #333;
  }

  .uploaded_file_list {
    /* height:126px;
    overflow:auto; */
    margin-left: -31px;
    min-height: 190px;
  }

  .sub-heading {
    font-size: 15px;
    font-weight: 500;
  }

  #pagination_files {
    margin-top: 15px;
    display: flex;
    gap: 5px;
  }

  #pagination_files button {
    padding: 5px 10px;
    border: 1px solid #ddd;
    background: white;
    cursor: pointer;
  }

  #pagination_files button.active {
    background: #007bff;
    color: white;
  }

  /* Divider line */
  .divider {
    width: 1px;
    background-color: #ddd;
    /* Light gray line */
    min-height: 100%;
    margin: auto;
  }

  .upload-label {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 10px;
    border: 2px dashed #007bff;
    border-radius: 12px;
    background: #f9fafb;
    cursor: pointer;
    transition: all 0.3s ease;
    text-align: center;
  }

  .upload-label:hover {
    background: #eef5ff;
    border-color: #0056b3;
  }

  .upload-icon {
    font-size: 18px;
    margin-bottom: 5px;
  }

  .upload-label p {
    font-size: 14px;
    margin: 0;
    color: #555;
  }

  .upload-label span {
    font-size: 14px;
    color: #007bff;
  }

  .file-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: white;
    border: 1px solid #ddd;
    padding: 10px 15px;
    margin-bottom: 8px;
    border-radius: 8px;
    transition: box-shadow 0.2s ease;
  }

  .file-item:hover {
    box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.06);
  }

  .file-label {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 1;
  }

  .file-checkbox {
    transform: scale(1.2);
    cursor: pointer;
  }

  .file-icon {
    font-size: 18px;
  }

  .file-name {
    text-decoration: none;
    color: #333;
    font-size: 15px;
  }

  .file-name:hover {
    color: #007bff;
  }

  .lesson-slides-container {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
    gap: 25px;
    margin-top: 20px;
  }

  .lesson-card {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }

  .lesson-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
  }

  .lesson-card img {
    width: 100%;
    height: 120px;
    object-fit: cover;
  }

  .lesson-info {
    padding: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .lesson-info h4 {
    font-size: 14px;
    margin: 0;
    color: #333;
  }

  .lesson-actions {
    display: flex;
    gap: 6px;
  }

  .lesson-actions button {
    border: none;
    background: transparent;
    cursor: pointer;
    font-size: 16px;
    padding: 4px;
    transition: transform 0.2s ease;
  }

  .lesson-actions button:hover {
    transform: scale(1.2);
  }

  .table-mobileLessons th,
  .table td {
    vertical-align: middle;
    font-size: 14px;
  }

  /* #customOverlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    justify-content: center;
    align-items: center;
    z-index: 9999;
    animation: fadeIn 0.3s ease-in-out;
  } */
  #customOverlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    justify-content: center;
    align-items: center;
    z-index: 1050;
  }

  .custom-modal-box {
    background: #fff;
    border-radius: 8px;
    width: 75%;
    max-width: 95%;
    text-align: left;
    padding: 0;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
    overflow: hidden;
  }

  /* .custom-modal-box {
    background: #fff;
    border-radius: 12px;
    width: 65%;
    max-width: 95%;
    text-align: left;
    position: relative;
    z-index: 10000;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.35);
    animation: slideDown 0.3s ease-out;
    
    
  } */
  #slidesModal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    justify-content: center;
    align-items: center;
    z-index: 9999;
    animation: fadeIn 0.3s ease-in-out;
  }

  #previewModal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    justify-content: center;
    align-items: center;
    z-index: 9999;
    animation: fadeIn 0.3s ease-in-out;
  }

  #confirmationModal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    justify-content: center;
    align-items: center;
    z-index: 9999;
    animation: fadeIn 0.3s ease-in-out;
  }

  .custom-modal-header {
    padding: 12px 16px;
    font-weight: bold;
    font-size: 16px;
    border-bottom: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .close-icon {
    cursor: pointer;
    font-size: 20px;
  }

  /* Modal body */
  .custom-modal-body {
    padding: 20px;
    font-size: 15px;
    color: #333;
  }

  .selected-files {
    margin-bottom: 15px;
    font-size: 14px;
    color: #444;
  }

  #customOverlay .form-group {
    margin-bottom: 15px;
  }

  #customOverlay .form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
  }

  /* Modal footer */
  .custom-modal-footer {
    padding: 15px 20px;
    text-align: right;
    background: #f9f9f9;
    border-top: 1px solid #ddd;
  }

  /* Buttons */
  .custom-btn {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    margin-left: 10px;
  }

  /* Animations */
  @keyframes fadeIn {
    from {
      opacity: 0;
    }

    to {
      opacity: 1;
    }
  }

  @keyframes slideDown {
    from {
      transform: translateY(-30px);
      opacity: 0;
    }

    to {
      transform: translateY(0);
      opacity: 1;
    }
  }

  .chat-input-wrapper {
    display: flex;
    align-items: flex-start;
    /* align top for multiline */
    /* border: 1px solid #ccc; */
    border-radius: 12px;
    padding: 2px;
    /* background: #f9f9f9; */
    height: 450px;
  }

  .chat-input-wrapper textarea {
    flex: 1;
    border: 1px solid #cccc;
    background: #ffffff;
    font-size: 13px;
    padding: 8px;
    outline: none;
    text-indent: 0 !important;
    resize: none;
    /* prevent dragging resize */
    height: 350px;
    /* fixed height (square-ish) */
    line-height: 1.5;
    /* good spacing for multiple lines */
  }

  #previewContainer {
    display: flex;
    gap: 10px;
  }

  #slidesContainer {
    display: flex;
    gap: 10px;
  }

  .chat-input-wrapper .enter-icon {
    background: #007bff;
    border: none;
    color: #fff;
    font-size: 20px;
    cursor: pointer;
    padding: 10px 14px;
    border-radius: 50%;
    margin-left: 8px;
    transition: 0.2s;
    align-self: flex-end;
    /* keep button at bottom */
  }

  .chat-input-wrapper .enter-icon:hover {
    background: #0056b3;
  }

  .confirmationModalbox {
    width: 50%;
  }

  .confirmationModal-body {
    height: 100px;
  }

  .sucess-note {
    display: inline-block;
    background: linear-gradient(135deg, #d4f5dd, #b7ebc7);
    border: 1px solid #9fdcae;
    color: #1e4620;
    border-radius: 12px;
    padding: 20px 25px;
    font-size: 18px;
    font-weight: 500;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  }

  .view-modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9999;

    display: flex;
    align-items: center;
    justify-content: center;
  }

  .view-modal .custom-modal-box {
    background: #fff;
    border-radius: 8px;
    padding: 20px;
    max-width: 600px;
    width: 90%;
    position: relative;
  }

  select.form-control {
    appearance: auto;
    /* Restore default browser dropdown */
    -webkit-appearance: auto;
    -moz-appearance: auto;
    background-image: none;
    /* Remove any overriding background */
  }

  .tags-input {
    min-height: 40px;
    cursor: text;
  }

  .tags-input-field {
    border: none;
    flex-grow: 1;
    outline: none;
    min-width: 120px;
  }

  .tag {
    margin: 2px;
    padding: 5px 10px;
    background: #007bff;
    color: #fff;
    border-radius: 20px;
    display: inline-flex;
    align-items: center;
    font-size: 14px;
  }

  .tag .remove {
    margin-left: 8px;
    cursor: pointer;
    font-weight: bold;
  }

  .btn-inline-spinner {
    display: inline-block;
    width: 14px;
    height: 14px;
    border: 2px solid rgba(255, 255, 255, 0.45);
    border-top-color: #fff;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
    vertical-align: -2px;
    margin-right: 8px;
  }
</style>
<script>

  // Close modal
  document.getElementById("confirmationModal").addEventListener("click", () => {
    document.getElementById("confirmationModal").style.display = "none";
  });

  // Close modal
  document.getElementById("closeSlidesBtn").addEventListener("click", () => {
    document.getElementById("slidesModal").style.display = "none";
  });
</script>

<script>

  // Close modal
  document.getElementById("closePreviewModal").addEventListener("click", () => {
    document.getElementById("previewModal").style.display = "none";
  });
</script>

<script>
  document.addEventListener("DOMContentLoaded", function () {
    // Select all "View" buttons and modals
    const viewButtons = document.querySelectorAll(".btn-view");

    viewButtons.forEach((btn, index) => {
      const modal = btn.closest("tr").querySelector(".view-modal");
      const closeIcon = modal.querySelector(".close-icon");

      // When clicking "View" button, open modal
      btn.addEventListener("click", function () {
        modal.style.display = "flex";
      });

      // When clicking "×" icon, close modal and stop video
      closeIcon.addEventListener("click", function () {
        modal.style.display = "none";

        const video = modal.querySelector("video");
        if (video) {
          video.pause();
          video.currentTime = 0; // reset to start
        }
      });

      // Optional: click outside modal to close
      modal.addEventListener("click", function (e) {
        if (e.target === modal) {
          modal.style.display = "none";
          const video = modal.querySelector("video");
          if (video) {
            video.pause();
            video.currentTime = 0;
          }
        }
      });
    });
  });
</script>

<script>

  let originalJSON = {};
  let originalJSONslideCount = 0;
  const submitPromptBtn = document.getElementById("submitPromptBtn");
  const submitPromptBtnDefaultText = submitPromptBtn ? submitPromptBtn.innerHTML : "";
  const generateImagesBtn = document.getElementById("generateImagesBtn");
  const generateImagesBtnDefaultText = generateImagesBtn ? generateImagesBtn.innerHTML : "";

  function setSubmitPromptLoading(isLoading) {
    if (!submitPromptBtn) return;

    submitPromptBtn.disabled = isLoading;
    submitPromptBtn.innerHTML = isLoading
      ? '<span class="btn-inline-spinner"></span>Generating lesson...'
      : submitPromptBtnDefaultText;
  }

  function setGenerateImagesLoading(isLoading) {
    if (!generateImagesBtn) return;

    generateImagesBtn.disabled = isLoading;
    generateImagesBtn.innerHTML = isLoading
      ? '<span class="btn-inline-spinner"></span>Generating images...'
      : generateImagesBtnDefaultText;
  }

  function submitPrompt() {
    const responseBox = document.getElementById("responseBox");

    // ---- 1. Read inputs ----
    const title = document.getElementById("promptTitle").value.trim();
    const targetAudience = document.getElementById("targetAudience").value.trim();
    const userPrompt = document.getElementById("userPrompt").value.trim();

    // collect specific areas (tags)
    const specificAreas = Array.from(
      document.querySelectorAll("#specificArea .tag")
    ).map(tag => tag.innerText.trim());

    // collect selected files
    const selectedCheckboxes = document.querySelectorAll(
      'input[name="selected_files[]"]:checked'
    );
    const selectedFiles = Array.from(selectedCheckboxes).map(cb => cb.value);

    // ---- 2. Validation ----
    if (!title) {
      alert("Please enter title!");
      return;
    }

    if (!userPrompt) {
      alert("Please enter prompt!");
      return;
    }

    setSubmitPromptLoading(true);

    // ---- 3. UI feedback ----
    responseBox.style.display = "block";
    responseBox.innerHTML = "⏳ Generating lesson content...";

    // ---- 4. AJAX request ----
    jQuery.ajax({
      url: "https://vowel5.vowel.work/administrator/index.php?option=com_aicontent&task=dashboard.createMobileLessonStep1",
      type: "POST",
      dataType: "json",
      data: {
        title: title,
        targetAudience: targetAudience,
        specificAreas: specificAreas,
        prompt: userPrompt,
        keys: selectedFiles
      },
      success: function (response) {
        console.log("response", response);
        handleStep1Response(response);
      },
      error: function (xhr, status, error) {
        console.error(error);
        setSubmitPromptLoading(false);
        responseBox.innerHTML =
          "<span style='color:red;'>❌ Failed to generate content</span>";
      }
    });
  }
  function handleStep1Response(step1response) {

  console.log("step1response", step1response);

  const responseBox = document.getElementById("responseBox");

  try {

    // Joomla JsonResponse format
    if (!step1response || !step1response.success) {

      setSubmitPromptLoading(false);
      responseBox.innerHTML =
        "<span style='color:red;'>❌ Server returned error</span>";

      console.error("Invalid response", step1response);

      return;
    }

    const result = step1response.data;

    if (!result || !result.slides) {

      setSubmitPromptLoading(false);
      responseBox.innerHTML =
        "<span style='color:red;'>❌ No slides returned</span>";

      console.error("Slides missing", result);

      return;
    }

    originalJSON = result;

    originalJSONslideCount = result.slides.length;

    const container = document.getElementById("slidesContainer");

    container.innerHTML = "";

    result.slides.forEach((slide, index) => {

      const slideDiv = document.createElement("div");

      slideDiv.className = "slide-box";

      slideDiv.innerHTML = `
        <h5>Slide ${index + 1}</h5>

        <label><strong>Title:</strong></label>

        <input type="text"
          id="title-${index}"
          value="${slide.title || ""}" />

        <label><strong>Description:</strong></label>

        <textarea id="ta-${index}"
          rows="4"
          style="width:100%; height:280px; white-space:pre-line;">
${slide.description || ""}
        </textarea>
      `;

      container.appendChild(slideDiv);

    });

    document.getElementById("customOverlay").style.display = "none";

    document.getElementById("slidesModal").style.display = "flex";

    responseBox.style.display = "none";
    setSubmitPromptLoading(false);

  }
  catch (e) {

    console.error("handleStep1Response error:", e);
    setSubmitPromptLoading(false);

    responseBox.innerHTML =
      "<pre>" + JSON.stringify(step1response, null, 2) + "</pre>";

  }

}



  async function submitGenerateImages(event) {
    event.preventDefault();
    setGenerateImagesLoading(true);

    try {
      if (!originalJSON.slides || !Array.isArray(originalJSON.slides)) {
        throw new Error("No slides found to generate images.");
      }

      // Let browser repaint so spinner is visible before network work starts.
      await new Promise(resolve => setTimeout(resolve, 0));

      const requests = originalJSON.slides.map((slide) => {
        return jQuery.ajax({
          url: "https://vowel5.vowel.work/administrator/index.php?option=com_aicontent&task=dashboard.createMobileLessonStep2",
          type: "POST",
          data: {
            title: slide.title
          },
          dataType: "json"
        })
          .then(function (response) {
            if (response) {
              const images = response.images || (response.body && response.body.images);
              slide.imageUrl = (images && images.length > 0) ? images[0].imageUrl : null;
            } else {
              slide.imageUrl = null;
            }
          })
          .catch(function (xhr) {
            console.error("Error for:", slide.title, xhr);
            slide.imageUrl = null;
          });
      });

      await Promise.all(requests);

      // Build preview
      let result = originalJSON;
      if (result.slides && Array.isArray(result.slides)) {
        const container = document.getElementById("previewContainer");
        container.innerHTML = "";

        result.slides.forEach((slide, index) => {
          const slideDiv = document.createElement("div");
          slideDiv.className = "slide-box";

          slideDiv.innerHTML = `
          <div style="height:75px;">
            <h5>Slide ${index + 1}</h5>
            <label><strong>${slide.title}</strong></label>
          </div>
          <div>
            ${slide.imageUrl
              ? `<img src="${slide.imageUrl}" alt="Slide ${index + 1} Image" style="max-width:100%;width:100%; border:1px solid #ccc; border-radius:8px; margin:10px 0;" />`
              : `<p style="color:gray;">No image available</p>`}
          </div>
          <label>${slide.description}</label>
        `;

          container.appendChild(slideDiv);
        });

        document.getElementById("slidesModal").style.display = "none";
        document.getElementById("previewModal").style.display = "flex";
      } else {
        document.getElementById("responseBox").innerHTML =
          `<pre>${JSON.stringify(result, null, 2)}</pre>`;
      }
    } catch (error) {
      console.error("Error:", error);
      document.getElementById("responseBox").innerHTML =
        `<span style="color:red;">❌ Error: ${error.message}</span>`;
    } finally {
      setGenerateImagesLoading(false);
    }
  }



  function submitSaveLesson(event) {
    event.preventDefault();

    try {
      // Example: assume you already have your modified lesson title & HTML content
      let lessonTitle = document.getElementById("promptTitle").value.trim();

      if (!lessonTitle) {
        alert("Please enter a lesson title!");
        return;
      }
      //let htmlContent = JSON.stringify(originalJSON); // or build HTML from originalJSON
      let htmlContent = document.getElementById("previewContainer").innerHTML;

      // AJAX call to save the lesson
      jQuery.ajax({
        url: 'https://vowel5.vowel.work/administrator/index.php?option=com_tjlms&task=course.saveMobileLesson',
        type: 'POST',
        data: {
          lesson_title: lessonTitle,
          htmlcontent: htmlContent
        },
        //dataType: 'json',
        success: function (response) {

          // show confirmation modal
          document.getElementById("previewContainer").innerHTML = "Thank You!";
          document.getElementById("previewModal").style.display = "none";
          document.getElementById("confirmationModal").style.display = "flex";
        },
        error: function (xhr, status, error) {
          console.error("Save error:", error);
          responseBox.innerHTML = `<span style="color:red;">Error saving lesson: ${error}</span>`;
        }
      });

    } catch (error) {
      console.error("Error:", error);
      responseBox.innerHTML = `<span style="color:red;">❌ Error: ${error.message}</span>`;
    }
  }

  // Show selected file name when user picks a file
  document.getElementById("fileInput").addEventListener("change", function () {
    const file = this.files[0];
    const fileNameDiv = document.getElementById("selectedFileName");
    if (file) {
      fileNameDiv.textContent = `📄 Selected: ${file.name}`;
    } else {
      fileNameDiv.textContent = "";
    }
  });

  // const lambdaUrl =
  //   "https://niv3iyankxgly5agjzy73ongmi0tfnvk.lambda-url.ap-south-1.on.aws/";

  const fileInput = document.getElementById("fileInput");
  const uploadBtn = document.getElementById("uploadBtn");
  const statusEl = document.getElementById("uploadStatus");

  uploadBtn.addEventListener("click", async () => {
    const file = fileInput.files[0];
    if (!file) {
      alert("Please select a file first!");
      return;
    }

    try {
      // 1️⃣ Ask Joomla (not Lambda) for presigned URL
      const formData = new FormData();
      formData.append("filename", file.name);
      formData.append("folderPath", "vowel5.vowel.work/input/"); // or dynamic

      const res = await fetch(
        "https://vowel5.vowel.work/administrator/index.php?option=com_aicontent&task=dashboard.uploadFiles",
        { method: "POST", body: formData }
      );

      const data = await res.json();
      if (!data.uploadUrl) throw new Error("No upload URL received");

      // 2️⃣ Upload file directly to S3
      const uploadRes = await fetch(data.uploadUrl, {
        method: "PUT",
        headers: { "Content-Type": file.type || "application/octet-stream" },
        body: file,
      });

      if (uploadRes.ok) {
        statusEl.innerText = `✅ Uploaded successfully: ${file.name}`;
        location.reload();
      } else {
        throw new Error(`Upload failed: ${uploadRes.status} ${uploadRes.statusText}`);
      }
    } catch (err) {
      console.error("Upload error:", err);
      statusEl.innerText = `❌ Upload failed: ${err.message}`;
    }
  });


  document
    .getElementById("uploadButton")
    .addEventListener("click", async function (e) {
      e.preventDefault();
      const selectedCheckboxes = document.querySelectorAll(
        'input[name="selected_files[]"]:checked'
      );
      if (selectedCheckboxes.length === 0) {
        alert("Please select at least one file to add to the chatbot.");
        return;
      }

      for (const checkbox of selectedCheckboxes) {
        const filename = checkbox.value;
        const payload = { filetobeIndexed: filename };

        try {
          const response = await fetch(
            "https://tako7b55sroxg5zh7yhydgyo2u0kvxjb.lambda-url.ap-south-1.on.aws/",
            {
              method: "POST",
              headers: { "Content-Type": "application/json" },
              body: JSON.stringify(payload),
            }
          );
          if (response.ok) {
            alert(`${filename} sent successfully`);
          } else {
            alert(`Error for ${filename}:`, response.statusText);
          }
        } catch (error) {
          console.error(`Request failed for ${filename}:`, error.message);
        }
      }
    });

  document.getElementById("createPodcast").addEventListener("click", async function (e) {
    e.preventDefault();

    const btn = this;
    btn.disabled = true;
    document.getElementById("podcastLoader").style.display = "flex"; // Show loader

    const selectedCheckboxes = document.querySelectorAll('input[name="selected_files[]"]:checked');
    if (selectedCheckboxes.length === 0) {
      alert("Please select at least one file!");
      btn.disabled = false;
      document.getElementById("podcastLoader").style.display = "none"; // Hide loader
      return;
    }

    for (const checkbox of selectedCheckboxes) {
      const filename = checkbox.value;
      const body = new URLSearchParams();
      body.append('filetobeIndexed', filename);

      try {
        const response = await fetch(
          "https://vowel5.vowel.work/index.php?option=com_api&app=vowelaimodel&resource=aipodcast",
          {
            method: "POST",
            headers: {
              "Content-Type": "application/x-www-form-urlencoded",
              "Authorization": "Bearer 132a54a4d8dd6328591a5faf15d94eef"
            },
            body: body.toString()
          }
        );

        const apiResponse = await response.json();
        if (response.status == 200) {
          alert(`✅ Podcast created successfully.` + apiResponse.data.result.originalfilename);

          //=== 2. Call Joomla saveAudioMobileLesson ===
          const lessonBody = new URLSearchParams();
          lessonBody.append("lesson_title", apiResponse.data.result.originalfilename);
          lessonBody.append("audiovideourl", apiResponse.data.result.url);

          const saveResponse = await fetch(
            "https://vowel5.vowel.work/administrator/index.php?option=com_tjlms&task=course.saveAudioMobileLesson",
            {
              method: "POST",
              headers: {
                "Content-Type": "application/x-www-form-urlencoded",
              },
              body: lessonBody.toString(),
            }
          );

          if (saveResponse) {
            const saveText = await saveResponse.text();
            window.location.reload();
          } else {
            alert("⚠️ Podcast generated, but failed to save in LMS.");
          }
        } else {
          alert("⚠️ Failed to generate podcast for " + filename);
        }

      } catch (err) {
        console.error("Fetch error:", err);
        alert(`❌ Request failed for ${filename}: ${err.message}`);
      }
    }

    btn.disabled = false;
    document.getElementById("podcastLoader").style.display = "none"; // Hide loader
  });








</script>
<script>
  const overlay = document.getElementById("customOverlay");
  const openBtn = document.getElementById("openBtn");
  const closeBtn = document.getElementById("closeBtn");
  const textarea = document.getElementById("userPrompt");

  // Open modal
  openBtn.addEventListener("click", () => {
    const selectedCheckboxes = document.querySelectorAll(
      'input[name="selected_files[]"]:checked'
    );

    const selectedFiles = Array.from(selectedCheckboxes).map(cb => {
      const fullPath = cb.value;
      // Extract filename only
      return fullPath.split(/[/\\]/).pop();
    });

    if (selectedFiles.length > 0) {
      document.getElementById("selectedFilesBox").innerHTML =
        `<strong>📂 Selected Files:</strong><br>${selectedFiles.join("<br>")}`;
    } else {
      document.getElementById("selectedFilesBox").innerHTML = ""; // blank if none
    }

    overlay.style.display = "flex";
  });




  // Close modal
  closeBtn.addEventListener("click", () => {
    overlay.style.display = "none";
  });

  // Close when clicking outside
  overlay.addEventListener("click", (e) => {
    if (e.target === overlay) {
      overlay.style.display = "none";
    }
  });

  // Submit with Enter (Shift+Enter for newline)
  textarea.addEventListener("keydown", function (e) {
    if (e.key === "Enter" && !e.shiftKey) {
      e.preventDefault();
      submitPrompt(e);
    }
  });
</script>
<script>
  document.getElementById("OKBtn").addEventListener("click", function () {
    location.reload();  // refreshes the whole page
  });
</script>
<script>
  document.addEventListener("DOMContentLoaded", function () {
    const viewButtons = document.querySelectorAll(".btn-view");

    viewButtons.forEach((btn, index) => {
      const modal = btn.closest("td").querySelector(".view-modal");
      const closeBtn = modal.querySelector(".close-icon");

      // Open modal
      btn.addEventListener("click", function (e) {
        e.preventDefault();
        modal.style.display = "flex";
      });

      // Close modal
      closeBtn.addEventListener("click", function () {
        modal.style.display = "none";
      });

      // Close if clicking outside modal box
      window.addEventListener("click", function (e) {
        if (e.target === modal) {
          modal.style.display = "none";
        }
      });
    });
  });
</script>
<!--<script>
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".btn-delete").forEach(btn => {
    btn.addEventListener("click", function () {
      const lessonId = this.getAttribute("data-id");
      const token    = this.getAttribute("data-token");

      if (!confirm("Are you sure you want to delete this lesson?")) {
        return;
      }

      // Joomla delete URL (administrator side)
      const url = "https://vowel5.vowel.work/administrator/index.php?option=com_tjlms&task=lessons.delete&" + token + "=1";

      // Prepare form data
      const formData = new FormData();
      formData.append("cid[]", lessonId);

      fetch(url, {
        method: "POST",
        body: formData,
        headers: {
          "X-Requested-With": "XMLHttpRequest"
        }
      })
        .then(res => res.text())
        .then(data => {
          console.log("Delete response:", data);

          // Remove row from table on success
          this.closest("tr").remove();
        })
        .catch(err => {
          alert("Failed to delete lesson: " + err);
        });
    });
  });
});
</script> -->
<script>
  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".btn-delete").forEach(btn => {
      btn.addEventListener("click", function () {
        const lessonId = this.getAttribute("data-id"); // Lesson ID
        const token = Joomla.getOptions("csrf.token"); // Get CSRF token name from Joomla
        if (!confirm("Are you sure you want to delete this lesson?")) {
          return;
        }
        // Delete URL (administrator side)
        const url = "index.php?option=com_tjlms&task=lesson.delete&format=json";
        // FormData
        const formData = new FormData();
        formData.append("cid[]", lessonId);
        fetch(url, {
          method: "POST",
          body: formData,
          headers: { "X-Requested-With": "XMLHttpRequest" },
          credentials: "same-origin"
        })
          .then(async (response) => {
            // Try JSON first
            try {
              return await response.clone().json();
            } catch {
              return await response.text();
            }
          })
          .then((data) => {
            // Success check
            // if ((typeof data === "object" && data.success !== false) || data === "1") {
            //   this.closest("tr").remove();
            // } else {
            //   alert("Failed to delete lesson. Please try again.");
            // }
          })
          .catch((err) => {
            alert("Error deleting lesson: " + err);
          });
      });
    });
  });
</script>
<!--script for specific area tag-->
<script>
  const container = document.getElementById("specificArea");
  const areaInput = document.getElementById("areaInput");

  areaInput.addEventListener("keydown", function (e) {
    if (e.key === "Enter" && this.value.trim() !== "") {
      e.preventDefault();

      const tag = document.createElement("span");
      tag.className = "badge badge-primary m-1 p-2";
      tag.textContent = this.value.trim();

      const close = document.createElement("span");
      close.textContent = " ×";
      close.style.cursor = "pointer";
      close.onclick = () => tag.remove();

      tag.appendChild(close);
      container.insertBefore(tag, areaInput);

      this.value = "";
    }
  });
</script>