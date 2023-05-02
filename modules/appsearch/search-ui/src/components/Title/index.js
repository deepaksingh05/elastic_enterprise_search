import React from "react";

// export const class RenderTitle extends React.Component {
//   render() {
//     const result = this.props.result;
//     let title = result.title.snippet.includes('<em>') ? result.title.snippet : result.title.raw;
//     return (
//       <span className="sui-result__title"
//       dangerouslySetInnerHTML={{ __html: title }}
//       />
//       )
//     }
//   }

export default (props) => {
  const result = props.result;
  return (
    <span className="sui-result__title"
      dangerouslySetInnerHTML={{ __html: result.title.raw }}
    />
  )
}
