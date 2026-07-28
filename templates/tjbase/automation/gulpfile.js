const gulp = require('gulp');
const sass = require('gulp-sass');
sass.compiler = require('node-sass');
//var sourcemaps = require('gulp-sourcemaps');

gulp.task('scss', function() {
    return gulp.src('../assets/custom/scss/mixed.min.scss')
        //.pipe(sourcemaps.init())
        .pipe(sass({ outputStyle: 'compressed' }).on('error', sass.logError))
        //.pipe(sourcemaps.write())
        .pipe(gulp.dest('../assets/custom/css/'));

});

gulp.task('watch', function() {
    gulp.watch('../assets/**/*.scss', ['scss']);
});

gulp.task('default', ['scss', 'watch']);