// Less configuration
const gulp = require('gulp');
const less = require('gulp-less');
const minifyCSS = require('gulp-minify-css');
const touch = require('gulp-touch-fd');
const uglify = require('gulp-uglify-es').default;
const rename = require('gulp-rename');

function swallowError(error) {
	console.log(error.toString())

	this.emit('end')
}

gulp.task('less', function(cb) {
  gulp
    .src(['themes/compact.less', 'themes/compact_night.less',
         'themes/light.less', 'themes/light-high-contrast.less', 'themes/night_blue.less', 'themes/night.less'])
    .pipe(less({javascriptEnabled: true}))
    .on('error', swallowError)
    .pipe(minifyCSS())
    .pipe(
      gulp.dest(function(f) {
        return f.base;
      })
    ).pipe(touch());
  cb();
});

gulp.task('minifyJS', function(cb) {
	gulp
		.src(['src/**/*.js'])
		.pipe(uglify())
		.on('error', swallowError)
		/* .pipe(rename({
            suffix: '.min'
        })) */
		.pipe(gulp.dest('js/'));

		cb();
});

gulp.task(
  'default',
  gulp.series('less', function(cb) {
		gulp.series(['less', 'minifyJS'])();

    gulp.watch(['themes/*.less', 'themes/*/*.less'], gulp.series('less'));
		gulp.watch(['src/**/*.js'], gulp.series('minifyJS'));
    cb();
  })
);
